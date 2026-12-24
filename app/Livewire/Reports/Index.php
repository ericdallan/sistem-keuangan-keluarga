<?php

namespace App\Livewire\Reports;

use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\FundRequest;
use App\Models\Income;
use App\Services\ReportExportService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('livewire.layout.app')]
#[Title('Laporan Keuangan')]
class Index extends Component
{
    // ── Active Tab Panel ────────────────────────────────────────
    public string $activeTab = 'summary';

    // ── State (Filter) ──────────────────────────────────────────
    public ?string $startMonth = null;
    public ?string $endMonth = null;
    public ?int $selectedUser = null;

    // ── Export Modal State ──────────────────────────────────────
    public bool $showExportModal = false;
    public bool $showPreviewModal = false;
    public string $exportFormat = 'pdf';
    public ?string $exportStartMonth = null;
    public ?string $exportEndMonth = null;

    // ── Filter Kategori ─────────────────────────────────────────
    public array $selectedCategories = ['income', 'expense', 'fund'];
    public ?int $exportSelectedUser = null;

    protected $queryString = [
        'activeTab'    => ['except' => 'summary'],
        'startMonth'   => ['except' => null],
        'endMonth'     => ['except' => null],
        'selectedUser' => ['except' => null],
    ];

    public function mount(): void
    {
        $now = now()->format('Y-m');
        $this->startMonth       = $this->startMonth ?? $now;
        $this->endMonth         = $this->endMonth ?? $now;
        $this->exportStartMonth = $this->startMonth;
        $this->exportEndMonth   = $this->endMonth;

        $isAdmin = Auth::user()->role === UserRole::Admin->value;
        if (! $isAdmin) {
            $this->selectedCategories = ['expense', 'fund'];
            if ($this->activeTab === 'income') {
                $this->activeTab = 'summary';
            }
        }
    }

    public function setTab(string $tab): void
    {
        $isAdmin = Auth::user()->role === UserRole::Admin->value;
        $allowed = $isAdmin
            ? ['summary', 'income', 'expense', 'fund']
            : ['summary', 'expense', 'fund'];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
            $this->dispatch('update-page-title', title: $this->getTabTitle($tab));
        }
    }

    private function getTabTitle(string $tab): string
    {
        return match ($tab) {
            'income'  => 'Laporan Pemasukan',
            'expense' => 'Laporan Pengeluaran',
            'fund'    => 'Laporan Pengajuan Dana',
            default   => 'Laporan Keuangan',
        };
    }

    // ── Export Modal Methods ─────────────────────────────────────
    public function openExportModal(?string $singleCategory = null, string $defaultFormat = 'pdf'): void
    {
        $isAdmin = Auth::user()->role === UserRole::Admin->value;

        $this->exportFormat       = in_array($defaultFormat, ['pdf', 'excel'], true) ? $defaultFormat : 'pdf';
        $this->exportStartMonth   = $this->startMonth;
        $this->exportEndMonth     = $this->endMonth;
        $this->exportSelectedUser = $this->selectedUser;

        if ($singleCategory && in_array($singleCategory, ['income', 'expense', 'fund'], true)) {
            $this->selectedCategories = ($singleCategory === 'income' && ! $isAdmin)
                ? ['expense', 'fund']
                : [$singleCategory];
        } else {
            $this->selectedCategories = $isAdmin
                ? ['income', 'expense', 'fund']
                : ['expense', 'fund'];
        }

        $this->showExportModal = true;
    }

    public function closeExportModal(): void
    {
        $this->showExportModal  = false;
        $this->showPreviewModal = false;
        $this->exportFormat     = 'pdf';
    }

    public function getExportLabel(): string
    {
        $start = Carbon::parse($this->exportStartMonth . '-01');
        $end   = Carbon::parse($this->exportEndMonth . '-01');

        if ($this->exportStartMonth === $this->exportEndMonth) {
            return $start->translatedFormat('F Y');
        }

        return $start->translatedFormat('M Y') . ' - ' . $end->translatedFormat('M Y');
    }

    public function previewPdf(): void
    {
        $this->validate([
            'exportStartMonth'   => 'required|date_format:Y-m',
            'exportEndMonth'     => 'required|date_format:Y-m|after_or_equal:exportStartMonth',
            'selectedCategories' => 'required|array|min:1',
        ]);

        $this->showPreviewModal = true;
    }

    public function downloadExport(): void
    {
        $this->validate([
            'exportStartMonth'   => 'required|date_format:Y-m',
            'exportEndMonth'     => 'required|date_format:Y-m|after_or_equal:exportStartMonth',
            'selectedCategories' => 'required|array|min:1',
        ]);

        $isAdmin = Auth::user()->role === UserRole::Admin->value;
        $userId  = $isAdmin ? $this->exportSelectedUser : Auth::id();

        $categories = $this->selectedCategories;
        if (! $isAdmin) {
            $categories = array_values(array_diff($categories, ['income']));
        }

        $this->dispatch('triggerDownload', [
            'format'     => $this->exportFormat,
            'start'      => $this->exportStartMonth,
            'end'        => $this->exportEndMonth,
            'user'       => $userId,
            'categories' => $categories,
        ]);

        $this->closeExportModal();
    }

    public function render(ReportService $service)
    {
        $user    = Auth::user();
        $isAdmin = $user->role === UserRole::Admin->value;

        $report = $service->getReport(
            $this->startMonth,
            $this->endMonth,
            $isAdmin ? $this->selectedUser : null,
            $user,
        );

        $users = $isAdmin ? $service->getUsersForFilter() : [];

        $start        = Carbon::parse($this->startMonth . '-01')->startOfMonth();
        $end          = Carbon::parse($this->endMonth . '-01')->endOfMonth();
        $filterUserId = $isAdmin ? $this->selectedUser : $user->id;

        // Koleksi untuk DataTable per tab
        $incomes = $isAdmin
            ? Income::whereBetween('date', [$start->toDateString(), $end->toDateString()])
                ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
                ->with('user')
                ->orderByDesc('date')
                ->get()
            : collect();

        $expenses = Expense::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
            ->with('user')
            ->orderByDesc('date')
            ->get();

        $fundRequests = FundRequest::whereBetween('created_at', [$start, $end])
            ->when($filterUserId, fn ($q) => $q->where('user_id', $filterUserId))
            ->with('user')
            ->orderByDesc('created_at')
            ->get();

        // Data Preview PDF
        $previewData = null;
        if ($this->showPreviewModal) {
            $previewService = app(ReportExportService::class);
            $previewUserId  = $isAdmin ? $this->exportSelectedUser : $user->id;
            $previewData    = $previewService->getPreviewData(
                $this->exportStartMonth,
                $this->exportEndMonth,
                $previewUserId,
                $this->selectedCategories,
            );
        }

        return view('livewire.reports.index', [
            'report'       => $report,
            'users'        => $users,
            'isAdmin'      => $isAdmin,
            'incomes'      => $incomes,
            'expenses'     => $expenses,
            'fundRequests' => $fundRequests,
            'previewData'  => $previewData,
        ])->layout('livewire.layout.app', ['title' => $this->getTabTitle($this->activeTab)]);
    }
}
