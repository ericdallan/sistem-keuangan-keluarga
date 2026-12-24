<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\FundRequest;
use App\Models\Income;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class ReportService
{
    public function getReport(
        ?string $startMonth = null,
        ?string $endMonth = null,
        ?int $userId = null,
        ?User $user = null
    ): array {
        $user          = $user ?? Auth::user();
        $isAdmin       = $user->role === UserRole::Admin->value;
        $currentUserId = $user->id;

        $startMonth = $startMonth ?? now()->format('Y-m');
        $endMonth   = $endMonth ?? $startMonth;

        $start = Carbon::parse($startMonth . '-01')->startOfMonth();
        $end   = Carbon::parse($endMonth . '-01')->endOfMonth();

        $monthLabel = $startMonth === $endMonth
            ? $start->translatedFormat('F Y')
            : $start->translatedFormat('M Y') . ' - ' . $end->translatedFormat('M Y');

        $filterUserId = $isAdmin ? $userId : $currentUserId;

        $approved = TransactionStatus::Approved->value;
        $pending  = TransactionStatus::Pending->value;
        $rejected = TransactionStatus::Rejected->value;

        // Pemasukan
        $incomeQuery = Income::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId));
        $totalIncome = (float) $incomeQuery->sum('amount');

        // Pengeluaran
        $expenseBase = Expense::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId));
        $totalExpense  = (float) (clone $expenseBase)->where('status', $approved)->sum('amount');
        $totalPending  = (float) (clone $expenseBase)->where('status', $pending)->sum('amount');
        $totalRejected = (float) (clone $expenseBase)->where('status', $rejected)->sum('amount');

        // Pengajuan Dana
        $fundBase = FundRequest::whereBetween('created_at', [$start, $end])
            ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId));
        $totalFundRequested = (float) (clone $fundBase)->sum('amount');
        $totalFundApproved  = (float) (clone $fundBase)->where('status', $approved)->sum('amount');
        $totalFundPending   = (float) (clone $fundBase)->where('status', $pending)->sum('amount');

        // Saldo akumulasi
        $accumulatedIncome  = (float) Income::when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))->sum('amount');
        $accumulatedExpense = (float) Expense::when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
            ->where('status', $approved)
            ->sum('amount');
        $balance = $accumulatedIncome - $accumulatedExpense;

        // Top Users
        $showTopUsers = $isAdmin && ! $filterUserId;
        $topUsers     = $showTopUsers ? $this->getTopUsers($start, $end, $currentUserId) : [];

        return [
            'start_month'        => $startMonth,
            'end_month'          => $endMonth,
            'month_label'        => $monthLabel,
            'show_top_users'     => $showTopUsers,
            'show_income_detail' => $isAdmin,
            'summary'            => [
                'balance'                => $balance,
                'total_income'           => $totalIncome,
                'total_expense'          => $totalExpense,
                'total_expense_pending'  => $totalPending,
                'total_expense_rejected' => $totalRejected,
                'fund_pending'           => $totalFundPending,
                'fund_requested'         => $totalFundRequested,
                'fund_approved'          => $totalFundApproved,
            ],
            'top_users' => $topUsers,
        ];
    }

    /**
     * Mengambil 5 pengguna dengan aktivitas keuangan tertinggi menggunakan 1 query agregasi
     * (menggantikan 4×N query dalam loop).
     */
    private function getTopUsers(Carbon $start, Carbon $end, int $excludeUserId): array
    {
        $startDate = $start->toDateString();
        $endDate   = $end->toDateString();
        $approved  = TransactionStatus::Approved->value;

        return User::query()
            ->select('id', 'name')
            ->where('id', '!=', $excludeUserId)
            ->withCount([
                'expenses as expense_count' => fn ($q) => $q->whereBetween('date', [$startDate, $endDate]),
                'fundRequests as fund_count' => fn ($q) => $q->whereBetween('created_at', [$start, $end]),
            ])
            ->withSum([
                'expenses as expense_amount' => fn ($q) => $q->where('status', $approved)
                    ->whereBetween('date', [$startDate, $endDate]),
                'fundRequests as fund_amount' => fn ($q) => $q->where('status', $approved)
                    ->whereBetween('created_at', [$start, $end]),
            ], 'amount')
            ->get()
            ->filter(fn ($user) => ($user->expense_count > 0) || ($user->fund_count > 0))
            ->map(function ($user) {
                $expenseAmount = (float) ($user->expense_amount ?? 0);
                $fundAmount    = (float) ($user->fund_amount ?? 0);

                return [
                    'user_id'        => $user->id,
                    'user_name'      => $user->name,
                    'expense_count'  => (int) $user->expense_count,
                    'expense_amount' => $expenseAmount,
                    'fund_count'     => (int) $user->fund_count,
                    'fund_amount'    => $fundAmount,
                    'total_activity' => (int) $user->expense_count + (int) $user->fund_count,
                    'total_amount'   => $expenseAmount + $fundAmount,
                ];
            })
            ->sortByDesc('total_amount')
            ->take(5)
            ->values()
            ->toArray();
    }

    public function getUsersForFilter(): array
    {
        return User::select('id', 'name', 'role')
            ->orderBy('name')
            ->get()
            ->toArray();
    }
}
