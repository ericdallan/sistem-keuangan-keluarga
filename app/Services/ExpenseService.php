<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\Notification;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Service untuk mengelola data pengeluaran (Expense).
 * Menangani CRUD, upload bukti privat, dan notifikasi status.
 */
class ExpenseService
{
    public const EVIDENCE_DISK = 'local';

    /**
     * Mengambil daftar pengeluaran dengan filter pencarian dan otorisasi.
     */
    public function getList(
        ?string $search = null,
        ?string $status = null,
        ?int $userId = null,
        ?int $month = null,
        ?int $year = null,
        int $perPage = 10,
        ?User $actor = null
    ): LengthAwarePaginator {
        $actor = $actor ?? Auth::user();
        $query = Expense::with('user')->latest();

        if ($actor->role === UserRole::User->value) {
            $query->where('user_id', $actor->id);
        } else {
            $query->when($userId, fn ($q) => $q->where('user_id', $userId));
        }

        $query->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->whereMonth('date', $month))
            ->when($year, fn ($q) => $q->whereYear('date', $year))
            ->when($search, fn ($q) => $q->where('description', 'like', "%{$search}%"));

        return $query->paginate($perPage);
    }

    /**
     * Menyimpan data pengeluaran baru beserta bukti upload ke private storage (local disk).
     */
    public function store(array $data, ?UploadedFile $evidence = null, ?User $actor = null): Expense
    {
        $actor = $actor ?? Auth::user();
        $path  = $evidence?->store('evidence', self::EVIDENCE_DISK);

        $expense = Expense::create([
            'user_id'       => $actor->id,
            'amount'        => $data['amount'],
            'description'   => $data['description'],
            'date'          => $data['date'],
            'evidence_path' => $path,
            'status'        => TransactionStatus::Pending->value,
        ]);

        $this->notifyAdmins($expense);

        return $expense;
    }

    /**
     * Memperbarui data pengeluaran dan mengganti file bukti jika ada file baru.
     */
    public function update(Expense $expense, array $data, ?UploadedFile $evidence = null): Expense
    {
        $updateData = [
            'amount'      => $data['amount'],
            'description' => $data['description'],
            'date'        => $data['date'],
        ];

        if ($evidence) {
            $this->deleteEvidenceFile($expense->evidence_path);
            $updateData['evidence_path'] = $evidence->store('evidence', self::EVIDENCE_DISK);
        }

        $expense->update($updateData);
        DashboardService::clearCache($expense->user_id);

        return $expense->fresh();
    }

    /**
     * Menyetujui pengeluaran secara aman (lockForUpdate) dan mengirim notifikasi ke user.
     *
     * @throws DomainException Jika pengeluaran sudah diproses sebelumnya.
     */
    public function approve(Expense $expense): void
    {
        $approvedExpense = DB::transaction(function () use ($expense) {
            $locked = Expense::whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransactionStatus::Pending->value) {
                throw new DomainException('Pengeluaran sudah diproses sebelumnya.');
            }

            $locked->update(['status' => TransactionStatus::Approved->value]);

            return $locked;
        });

        DashboardService::clearCache($approvedExpense->user_id);
        $this->notifyUser($approvedExpense, TransactionStatus::Approved->value);
    }

    /**
     * Menolak pengeluaran secara aman (lockForUpdate) dan mengirim notifikasi ke user.
     *
     * @throws DomainException Jika pengeluaran sudah diproses sebelumnya.
     */
    public function reject(Expense $expense): void
    {
        $rejectedExpense = DB::transaction(function () use ($expense) {
            $locked = Expense::whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransactionStatus::Pending->value) {
                throw new DomainException('Pengeluaran sudah diproses sebelumnya.');
            }

            $locked->update(['status' => TransactionStatus::Rejected->value]);

            return $locked;
        });

        DashboardService::clearCache($rejectedExpense->user_id);
        $this->notifyUser($rejectedExpense, TransactionStatus::Rejected->value);
    }

    /**
     * Mencari data Expense berdasarkan uuid.
     */
    public function findByUuid(string $uuid): Expense
    {
        return Expense::where('uuid_expenses', $uuid)->firstOrFail();
    }

    /**
     * Menghapus pengeluaran dan file bukti terkait.
     */
    public function delete(Expense $expense): void
    {
        $userId = $expense->user_id;
        $this->deleteEvidenceFile($expense->evidence_path);
        $expense->delete();
        DashboardService::clearCache($userId);
    }

    /**
     * Menghapus file bukti dari private disk (local) dan fallback legacy public disk.
     */
    private function deleteEvidenceFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (Storage::disk(self::EVIDENCE_DISK)->exists($path)) {
            Storage::disk(self::EVIDENCE_DISK)->delete($path);
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    // ── Helper Notifikasi ───────────────────────────────────────────

    private function notifyAdmins(Expense $expense): void
    {
        $admins = User::where('role', UserRole::Admin->value)->get();

        foreach ($admins as $admin) {
            Notification::create([
                'user_id'         => $admin->id,
                'notifiable_id'   => $expense->id,
                'notifiable_type' => Expense::class,
                'data'            => [
                    'icon'  => 'bi-arrow-up-circle',
                    'color' => 'text-danger',
                    'title' => 'Pengeluaran Baru',
                    'body'  => $expense->user->name . ': Rp ' . number_format($expense->amount, 0, ',', '.'),
                    'url'   => route('expenses.index'),
                ],
            ]);
        }
    }

    private function notifyUser(Expense $expense, string $status): void
    {
        $isApproved = $status === TransactionStatus::Approved->value;

        Notification::create([
            'user_id'         => $expense->user_id,
            'notifiable_id'   => $expense->id,
            'notifiable_type' => Expense::class,
            'data'            => [
                'icon'  => $isApproved ? 'bi-check-circle' : 'bi-x-circle',
                'color' => $isApproved ? 'text-success' : 'text-danger',
                'title' => 'Pengeluaran ' . ($isApproved ? 'Disetujui' : 'Ditolak'),
                'body'  => 'Status pengeluaran Rp ' . number_format($expense->amount, 0, ',', '.') . ' Anda telah ' . ($isApproved ? 'disetujui.' : 'ditolak.'),
                'url'   => route('expenses.index'),
            ],
        ]);
    }
}
