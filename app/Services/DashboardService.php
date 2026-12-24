<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\FundRequest;
use App\Models\Income;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Service untuk menangani logika bisnis di Dashboard.
 * Bertanggung jawab atas perhitungan saldo, ringkasan keuangan,
 * dan penyediaan data untuk aktivitas terbaru serta grafik.
 */
class DashboardService
{
    private const CHART_CACHE_TTL_SECONDS = 300;

    /**
     * Menghapus cache grafik dashboard untuk admin dan/atau user tertentu.
     */
    public static function clearCache(?int $userId = null): void
    {
        Cache::forget(self::chartCacheKey(true, 0));

        if ($userId !== null) {
            Cache::forget(self::chartCacheKey(false, $userId));
        }
    }

    private static function chartCacheKey(bool $isAdmin, int $userId): string
    {
        return $isAdmin
            ? 'dashboard:monthly_chart:admin'
            : "dashboard:monthly_chart:user:{$userId}";
    }

    /**
     * Mengambil ringkasan data keuangan (saldo, pemasukan, pengeluaran).
     * Data dibedakan berdasarkan role: Admin melihat global, User melihat personal.
     */
    public function getSummary(?User $user = null): array
    {
        $user    = $user ?? Auth::user();
        $now     = now();
        $start   = $now->copy()->startOfMonth()->toDateString();
        $end     = $now->copy()->endOfMonth()->toDateString();
        $isAdmin = $user->role === UserRole::Admin->value;
        $userId  = $user->id;

        $approved = TransactionStatus::Approved->value;
        $pending  = TransactionStatus::Pending->value;

        if ($isAdmin) {
            $totalIncomeAll   = (float) Income::sum('amount');
            $totalIncomeMonth = (float) Income::whereBetween('date', [$start, $end])->sum('amount');

            $totalExpenseAll   = (float) Expense::where('status', $approved)->sum('amount');
            $balance           = $totalIncomeAll - $totalExpenseAll;
            $totalExpenseMonth = (float) Expense::where('status', $approved)
                ->whereBetween('date', [$start, $end])
                ->sum('amount');

            $pendingExpenses       = Expense::where('status', $pending)->count();
            $pendingFundRequests   = FundRequest::where('status', $pending)->count();
            $myPendingExpenses     = 0;
            $myPendingFundRequests = 0;
        } else {
            $totalIncomeAll   = (float) Income::where('user_id', $userId)->sum('amount');
            $totalIncomeMonth = (float) Income::where('user_id', $userId)
                ->whereBetween('date', [$start, $end])
                ->sum('amount');

            $totalExpenseAll   = (float) Expense::where('user_id', $userId)
                ->where('status', $approved)
                ->sum('amount');
            $balance           = $totalIncomeAll - $totalExpenseAll;
            $totalExpenseMonth = (float) Expense::where('user_id', $userId)
                ->where('status', $approved)
                ->whereBetween('date', [$start, $end])
                ->sum('amount');

            $pendingExpenses     = 0;
            $pendingFundRequests = 0;
            $myPendingExpenses   = Expense::where('user_id', $userId)
                ->where('status', $pending)
                ->count();
            $myPendingFundRequests = FundRequest::where('user_id', $userId)
                ->where('status', $pending)
                ->count();
        }

        return [
            'total_income_all'         => $totalIncomeAll,
            'total_income_month'       => $totalIncomeMonth,
            'total_expense_all'        => $totalExpenseAll,
            'total_expense_month'      => $totalExpenseMonth,
            'balance'                  => $balance,
            'pending_expenses'         => $pendingExpenses,
            'pending_fund_requests'    => $pendingFundRequests,
            'my_pending_fund_requests' => $myPendingFundRequests,
            'recent_activities'        => $this->getRecentActivities($isAdmin, $userId),
            'my_pending_expenses'      => $myPendingExpenses,
            'current_month_label'      => $now->translatedFormat('F Y'),
        ];
    }

    /**
     * Mengambil daftar aktivitas terbaru untuk ditampilkan di dashboard.
     * Menggabungkan data dari Expense, FundRequest, dan Income (khusus admin).
     */
    private function getRecentActivities(bool $isAdmin, int $userId): Collection
    {
        $items       = collect();
        $expenseCfg  = Expense::typeConfig();
        $fundCfg     = FundRequest::typeConfig();
        $incomeCfg   = Income::typeConfig();

        $expenses = Expense::with('user')
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId))
            ->latest()->take(10)->get()
            ->map(fn ($e) => (object) [
                'type'         => 'expense',
                'date'         => $e->date,
                'user_name'    => $e->user->name ?? '-',
                'label'        => $e->description,
                'amount'       => $e->amount,
                'amount_sign'  => '-',
                'amount_color' => $expenseCfg['amount_color'],
                'status_badge' => TransactionStatus::badgeFor($e->status),
                'icon_bg'      => $expenseCfg['bg'],
                'icon_color'   => $expenseCfg['color'],
                'icon'         => $expenseCfg['icon'],
                'type_label'   => $expenseCfg['label'],
                'sorted_at'    => $e->created_at,
            ]);

        $funds = FundRequest::with('user')
            ->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId))
            ->latest()->take(10)->get()
            ->map(fn ($f) => (object) [
                'type'         => 'fund_request',
                'date'         => $f->created_at->toDateString(),
                'user_name'    => $f->user->name ?? '-',
                'label'        => $f->reason,
                'amount'       => $f->amount,
                'amount_sign'  => '+',
                'amount_color' => $fundCfg['amount_color'],
                'status_badge' => TransactionStatus::badgeFor($f->status),
                'icon_bg'      => $fundCfg['bg'],
                'icon_color'   => $fundCfg['color'],
                'icon'         => $fundCfg['icon'],
                'type_label'   => $fundCfg['label'],
                'sorted_at'    => $f->created_at,
            ]);

        $items = $items->merge($expenses)->merge($funds);

        if ($isAdmin) {
            $incomes = Income::with('user')
                ->latest()->take(10)->get()
                ->map(fn ($i) => (object) [
                    'type'         => 'income',
                    'date'         => $i->date,
                    'user_name'    => $i->user->name ?? 'Admin',
                    'label'        => $i->description,
                    'amount'       => $i->amount,
                    'amount_sign'  => '+',
                    'amount_color' => $incomeCfg['amount_color'],
                    'status_badge' => Income::statusBadge('recorded'),
                    'icon_bg'      => $incomeCfg['bg'],
                    'icon_color'   => $incomeCfg['color'],
                    'icon'         => $incomeCfg['icon'],
                    'type_label'   => $incomeCfg['label'],
                    'sorted_at'    => $i->created_at,
                ]);

            $items = $items->merge($incomes);
        }

        return $items->sortByDesc('sorted_at')->take(8)->values();
    }

    /**
     * Menyiapkan data untuk grafik keuangan dalam 12 bulan terakhir.
     * Menggunakan 2 query agregasi GROUP BY + Cache (menggantikan 24 query dalam loop).
     */
    public function getMonthlyChart(?User $user = null): array
    {
        $user    = $user ?? Auth::user();
        $isAdmin = $user->role === UserRole::Admin->value;
        $userId  = $user->id;

        return Cache::remember(
            self::chartCacheKey($isAdmin, $userId),
            self::CHART_CACHE_TTL_SECONDS,
            function () use ($isAdmin, $userId) {
                $startDate = now()->subMonths(11)->startOfMonth()->toDateString();
                $endDate   = now()->endOfMonth()->toDateString();
                $ymExpr    = $this->yearMonthExpression('date');

                $incomeByMonth = Income::query()
                    ->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId))
                    ->whereBetween('date', [$startDate, $endDate])
                    ->selectRaw("{$ymExpr} as ym, SUM(amount) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym');

                $expenseByMonth = Expense::query()
                    ->where('status', TransactionStatus::Approved->value)
                    ->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId))
                    ->whereBetween('date', [$startDate, $endDate])
                    ->selectRaw("{$ymExpr} as ym, SUM(amount) as total")
                    ->groupBy('ym')
                    ->pluck('total', 'ym');

                $months   = [];
                $incomes  = [];
                $expenses = [];

                for ($i = 11; $i >= 0; $i--) {
                    $date       = now()->subMonths($i);
                    $ymKey      = $date->format('Y-m');
                    $months[]   = $date->translatedFormat('M Y');
                    $incomes[]  = (float) ($incomeByMonth[$ymKey] ?? 0);
                    $expenses[] = (float) ($expenseByMonth[$ymKey] ?? 0);
                }

                return compact('months', 'incomes', 'expenses');
            }
        );
    }

    /**
     * Mengembalikan ekspresi SQL YYYY-MM yang kompatibel dengan MySQL, PostgreSQL, dan SQLite.
     */
    private function yearMonthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql'  => "TO_CHAR({$column}, 'YYYY-MM')",
            default  => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }
}
