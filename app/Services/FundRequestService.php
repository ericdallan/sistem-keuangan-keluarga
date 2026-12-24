<?php

namespace App\Services;

use App\Enums\IncomeCategory;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\FundRequest;
use App\Models\Income;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service untuk mengelola pengajuan dana (Fund Request).
 * Menangani pengajuan oleh user dan proses approval oleh admin.
 */
class FundRequestService
{
    /**
     * Mengambil daftar pengajuan dana dengan filter pencarian dan otorisasi.
     * User hanya melihat pengajuannya sendiri, Admin melihat seluruh pengajuan.
     */
    public function getList(
        ?string $search = null,
        ?string $status = null,
        ?int $userId = null,
        ?string $month = null,
        int $perPage = 10,
        ?User $actor = null
    ): LengthAwarePaginator {
        $actor = $actor ?? Auth::user();
        $query = FundRequest::with('user')->latest();

        if ($actor->role === UserRole::User->value) {
            $query->where('user_id', $actor->id);
        } else {
            $query->when($userId, fn ($q) => $q->where('user_id', $userId));
        }

        $query->when($search, fn ($q) => $q->where('reason', 'like', "%{$search}%"))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($month, fn ($q) => $q->where('month', $month));

        return $query->paginate($perPage);
    }

    /**
     * Mencari pengajuan dana berdasarkan ID (numeric) atau UUID.
     */
    public function findOrFail(int|string $id): FundRequest
    {
        if (is_numeric($id)) {
            return FundRequest::with('user')->findOrFail($id);
        }

        return FundRequest::with('user')->where('uuid_fund_requests', $id)->firstOrFail();
    }

    /**
     * Menyimpan pengajuan dana baru yang dibuat oleh user.
     */
    public function store(array $data, ?User $actor = null): FundRequest
    {
        $actor = $actor ?? Auth::user();

        $fundRequest = FundRequest::create([
            'user_id' => $actor->id,
            'amount'  => $data['amount'],
            'reason'  => $data['reason'],
            'date'    => now()->toDateString(),
            'month'   => $data['month'],
            'status'  => TransactionStatus::Pending->value,
        ]);

        $this->notifyAdmins($fundRequest);

        return $fundRequest;
    }

    /**
     * Memperbarui data pengajuan dana (hanya berlaku jika status masih pending).
     */
    public function update(FundRequest $fundRequest, array $data): FundRequest
    {
        $fundRequest->update([
            'amount' => $data['amount'],
            'reason' => $data['reason'],
            'month'  => $data['month'],
        ]);

        return $fundRequest->fresh();
    }

    /**
     * Menyetujui pengajuan dana dan otomatis menambahkannya ke Master Pemasukan (Income).
     * Menggunakan Pessimistic Locking (lockForUpdate) di dalam DB Transaction
     * untuk mencegah double-approval & duplikasi Income.
     *
     * @throws DomainException Jika pengajuan sudah diproses sebelumnya.
     */
    public function approve(FundRequest $fundRequest): void
    {
        $approvedRequest = DB::transaction(function () use ($fundRequest) {
            $locked = FundRequest::whereKey($fundRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransactionStatus::Pending->value) {
                throw new DomainException('Pengajuan dana sudah diproses sebelumnya.');
            }

            $locked->update(['status' => TransactionStatus::Approved->value]);

            $incomeDate = Carbon::createFromFormat('Y-m', $locked->month)
                ->startOfMonth()
                ->toDateString();

            Income::create([
                'uuid_incomes' => (string) Str::uuid(),
                'user_id'      => $locked->user_id,
                'amount'       => $locked->amount,
                'description'  => 'Pencairan Dana: ' . $locked->reason,
                'date'         => $incomeDate,
                'category'     => IncomeCategory::FundRequest->value,
            ]);

            return $locked;
        });

        DashboardService::clearCache($approvedRequest->user_id);
        $this->notifyUser($approvedRequest, TransactionStatus::Approved->value);
    }

    /**
     * Menolak pengajuan dana dan mengirim notifikasi ke user.
     *
     * @throws DomainException Jika pengajuan sudah diproses sebelumnya.
     */
    public function reject(FundRequest $fundRequest, ?string $reason = null): void
    {
        $rejectedRequest = DB::transaction(function () use ($fundRequest) {
            $locked = FundRequest::whereKey($fundRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransactionStatus::Pending->value) {
                throw new DomainException('Pengajuan dana sudah diproses sebelumnya.');
            }

            $locked->update(['status' => TransactionStatus::Rejected->value]);

            return $locked;
        });

        DashboardService::clearCache($rejectedRequest->user_id);
        $this->notifyUser($rejectedRequest, TransactionStatus::Rejected->value);
    }

    /**
     * Menghapus data pengajuan dana.
     */
    public function delete(FundRequest $fundRequest): void
    {
        $userId = $fundRequest->user_id;
        $fundRequest->delete();
        DashboardService::clearCache($userId);
    }

    /**
     * Menghitung jumlah pengajuan yang masih dalam status pending.
     */
    public function countPending(): int
    {
        return FundRequest::where('status', TransactionStatus::Pending->value)->count();
    }

    // ── Helper Notifikasi ───────────────────────────────────────────

    private function notifyAdmins(FundRequest $fundRequest): void
    {
        $admins = User::where('role', UserRole::Admin->value)->get();

        foreach ($admins as $admin) {
            Notification::create([
                'user_id'         => $admin->id,
                'notifiable_id'   => $fundRequest->id,
                'notifiable_type' => FundRequest::class,
                'data'            => [
                    'icon'  => 'bi-cash-coin',
                    'color' => 'text-primary',
                    'title' => 'Pengajuan Dana Baru',
                    'body'  => $fundRequest->user->name . ': Rp ' . number_format($fundRequest->amount, 0, ',', '.'),
                    'url'   => route('fund-requests.index'),
                ],
            ]);
        }
    }

    private function notifyUser(FundRequest $fundRequest, string $status): void
    {
        $isApproved = $status === TransactionStatus::Approved->value;

        Notification::create([
            'user_id'         => $fundRequest->user_id,
            'notifiable_id'   => $fundRequest->id,
            'notifiable_type' => FundRequest::class,
            'data'            => [
                'icon'  => $isApproved ? 'bi-check-circle' : 'bi-x-circle',
                'color' => $isApproved ? 'text-success' : 'text-danger',
                'title' => 'Pengajuan Dana ' . ($isApproved ? 'Disetujui' : 'Ditolak'),
                'body'  => 'Pengajuan dana Rp ' . number_format($fundRequest->amount, 0, ',', '.') . ' Anda telah ' . ($isApproved ? 'disetujui.' : 'ditolak.'),
                'url'   => route('fund-requests.index'),
            ],
        ]);
    }
}
