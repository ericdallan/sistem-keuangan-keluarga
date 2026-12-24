<?php

namespace App\Exports;

use App\Enums\UserRole;
use App\Exports\Sheets\PivotSummarySheet;
use App\Exports\Sheets\TransactionDetailSheet;
use App\Models\Expense;
use App\Models\FundRequest;
use App\Models\Income;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ReportExport implements WithMultipleSheets
{
    public function __construct(
        private string $startMonth,
        private string $endMonth,
        private ?int $userId = null,
        private array $categories = ['income', 'expense', 'fund'],
        private ?User $actor = null,
    ) {}

    public function sheets(): array
    {
        $actor        = $this->actor ?? Auth::user();
        $isAdmin      = $actor->role === UserRole::Admin->value;
        $filterUserId = $isAdmin ? $this->userId : $actor->id;

        $start       = Carbon::parse($this->startMonth . '-01')->startOfMonth();
        $end         = Carbon::parse($this->endMonth . '-01')->endOfMonth();
        $periodLabel = $this->getPeriodLabel();

        $filterUserName = $filterUserId ? User::find($filterUserId)?->name : null;

        $categories = $this->categories;
        if (! $isAdmin) {
            $categories = array_values(array_diff($categories, ['income']));
        }

        $incomes      = collect();
        $expenses     = collect();
        $fundRequests = collect();

        if (in_array('income', $categories, true)) {
            $incomes = Income::whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
                ->with('user')
                ->orderByDesc('date')
                ->get();
        }

        if (in_array('expense', $categories, true)) {
            $expenses = Expense::whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
                ->with('user')
                ->orderByDesc('date')
                ->get();
        }

        if (in_array('fund', $categories, true)) {
            $fundRequests = FundRequest::whereBetween('created_at', [$start, $end])
                ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
                ->with('user')
                ->orderByDesc('created_at')
                ->get();
        }

        $sheets = [
            new PivotSummarySheet(
                start: $start,
                end: $end,
                periodLabel: $periodLabel,
                filterUserName: $filterUserName,
                incomes: $incomes,
                expenses: $expenses,
                fundRequests: $fundRequests,
                categories: $categories,
            ),
        ];

        if (in_array('income', $categories, true)) {
            $sheets[] = new TransactionDetailSheet('income', 'Pemasukan', $periodLabel, $incomes);
        }

        if (in_array('expense', $categories, true)) {
            $sheets[] = new TransactionDetailSheet('expense', 'Pengeluaran', $periodLabel, $expenses);
        }

        if (in_array('fund', $categories, true)) {
            $sheets[] = new TransactionDetailSheet('fund', 'Pengajuan Dana', $periodLabel, $fundRequests);
        }

        return $sheets;
    }

    private function getPeriodLabel(): string
    {
        $start = Carbon::parse($this->startMonth . '-01');
        $end   = Carbon::parse($this->endMonth . '-01');

        return $this->startMonth === $this->endMonth
            ? $start->translatedFormat('F Y')
            : $start->translatedFormat('M Y') . ' - ' . $end->translatedFormat('M Y');
    }
}
