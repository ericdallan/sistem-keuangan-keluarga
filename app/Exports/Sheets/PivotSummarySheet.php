<?php

namespace App\Exports\Sheets;

use App\Enums\IncomeCategory;
use App\Enums\TransactionStatus;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PivotSummarySheet implements FromArray, WithStyles, WithTitle, WithColumnWidths
{
    private int $monthlyHeaderRow = 0;
    private int $monthlyStartRow  = 0;
    private int $monthlyEndRow    = 0;
    private int $monthlyTotalRow  = 0;

    private int $userHeaderRow = 0;
    private int $userStartRow  = 0;
    private int $userEndRow    = 0;
    private int $userTotalRow  = 0;

    private int $catHeaderRow = 0;
    private int $catStartRow  = 0;
    private int $catEndRow    = 0;
    private int $catTotalRow  = 0;

    public function __construct(
        private Carbon $start,
        private Carbon $end,
        private string $periodLabel,
        private ?string $filterUserName,
        private Collection $incomes,
        private Collection $expenses,
        private Collection $fundRequests,
        private array $categories,
    ) {}

    public function title(): string
    {
        return 'Ringkasan Pivot';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 24,
            'B' => 20,
            'C' => 22,
            'D' => 22,
            'E' => 22,
            'F' => 20,
            'G' => 16,
        ];
    }

    public function array(): array
    {
        $rows = [];

        // ── Banner Header (Rows 1–3) ──────────────────────────────
        $rows[] = ['LAPORAN KEUANGAN KELUARGA — PIVOT SUMMARY', '', '', '', '', '', ''];
        $rows[] = [
            'Periode: ' . $this->periodLabel . '   |   Pengguna: ' . ($this->filterUserName ?: 'Semua Pengguna') . '   |   Dicetak: ' . now()->translatedFormat('d M Y H:i'),
            '', '', '', '', '', '',
        ];
        $rows[] = ['', '', '', '', '', '', ''];

        // ── KPI Cards Strip (Rows 4–6) ────────────────────────────
        $totalIncome          = (float) $this->incomes->sum('amount');
        $totalExpenseApproved = (float) $this->expenses->where('status', TransactionStatus::Approved->value)->sum('amount');
        $totalExpensePending  = (float) $this->expenses->where('status', TransactionStatus::Pending->value)->sum('amount');
        $totalFundApproved    = (float) $this->fundRequests->where('status', TransactionStatus::Approved->value)->sum('amount');

        $rows[] = ['RINGKASAN EKSEKUTIF (KPI)', '', '', '', '', '', ''];
        $rows[] = [
            'Total Pemasukan',
            'Pengeluaran Disetujui',
            'Pengeluaran Pending',
            'Pengajuan Disetujui',
            'Arus Kas Bersih',
            'Rasio Tabungan',
            'Total Transaksi',
        ];
        $rows[] = [
            $totalIncome,
            $totalExpenseApproved,
            $totalExpensePending,
            $totalFundApproved,
            '=A6-B6',
            '=IF(A6>0,(A6-B6)/A6,0)',
            $this->incomes->count() + $this->expenses->count() + $this->fundRequests->count(),
        ];
        $rows[] = ['', '', '', '', '', '', ''];

        // ── PIVOT 1: Bulan × Jenis Transaksi ─────────────────────
        $rows[] = ['PIVOT 1 — REKAP BULANAN (BULAN × JENIS TRANSAKSI)', '', '', '', '', '', ''];
        $rows[] = [
            'Bulan',
            'Pemasukan',
            'Pengeluaran (Approved)',
            'Pengeluaran (Pending)',
            'Pengajuan (Approved)',
            'Arus Kas Bersih',
            'Rasio Keluar %',
        ];
        $this->monthlyHeaderRow = count($rows);
        $this->monthlyStartRow  = $this->monthlyHeaderRow + 1;

        $period = CarbonPeriod::create($this->start->copy()->startOfMonth(), '1 month', $this->end->copy()->startOfMonth());

        foreach ($period as $monthDate) {
            $ym = $monthDate->format('Y-m');
            $r  = count($rows) + 1;

            $mIncome = (float) $this->incomes
                ->filter(fn ($i) => $i->date->format('Y-m') === $ym)
                ->sum('amount');

            $mExpenseApp = (float) $this->expenses
                ->filter(fn ($e) => $e->date->format('Y-m') === $ym && $e->status === TransactionStatus::Approved->value)
                ->sum('amount');

            $mExpensePen = (float) $this->expenses
                ->filter(fn ($e) => $e->date->format('Y-m') === $ym && $e->status === TransactionStatus::Pending->value)
                ->sum('amount');

            $mFundApp = (float) $this->fundRequests
                ->filter(fn ($f) => $f->created_at->format('Y-m') === $ym && $f->status === TransactionStatus::Approved->value)
                ->sum('amount');

            $rows[] = [
                $monthDate->translatedFormat('F Y'),
                $mIncome,
                $mExpenseApp,
                $mExpensePen,
                $mFundApp,
                "=B{$r}-C{$r}",
                "=IF(B{$r}>0,C{$r}/B{$r},0)",
            ];
        }

        $this->monthlyEndRow   = count($rows);
        $this->monthlyTotalRow = $this->monthlyEndRow + 1;
        $mS = $this->monthlyStartRow;
        $mE = $this->monthlyEndRow;
        $mT = $this->monthlyTotalRow;

        $rows[] = [
            'GRAND TOTAL',
            "=SUM(B{$mS}:B{$mE})",
            "=SUM(C{$mS}:C{$mE})",
            "=SUM(D{$mS}:D{$mE})",
            "=SUM(E{$mS}:E{$mE})",
            "=SUM(F{$mS}:F{$mE})",
            "=IF(B{$mT}>0,C{$mT}/B{$mT},0)",
        ];
        $rows[] = ['', '', '', '', '', '', ''];

        // ── PIVOT 2: Anggota Keluarga × Jenis & Status ───────────
        $rows[] = ['PIVOT 2 — REKAP PER ANGGOTA KELUARGA', '', '', '', '', '', ''];
        $rows[] = [
            'Anggota Keluarga',
            'Pemasukan',
            'Pengeluaran (Approved)',
            'Pengeluaran (Pending)',
            'Pengajuan (Approved)',
            'Jml Transaksi',
            'Porsi Keluar %',
        ];
        $this->userHeaderRow = count($rows);
        $this->userStartRow  = $this->userHeaderRow + 1;

        $userNames = collect()
            ->merge($this->incomes->pluck('user.name'))
            ->merge($this->expenses->pluck('user.name'))
            ->merge($this->fundRequests->pluck('user.name'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        if ($userNames->isEmpty()) {
            $userNames = collect(['-']);
        }

        $userRowCount = $userNames->count();
        $expectedUserTotalRow = $this->userStartRow + $userRowCount;

        foreach ($userNames as $name) {
            $r = count($rows) + 1;

            $uIn = $this->incomes->filter(fn ($i) => ($i->user->name ?? '-') === $name);
            $uEx = $this->expenses->filter(fn ($e) => ($e->user->name ?? '-') === $name);
            $uFr = $this->fundRequests->filter(fn ($f) => ($f->user->name ?? '-') === $name);

            $rows[] = [
                $name,
                (float) $uIn->sum('amount'),
                (float) $uEx->where('status', TransactionStatus::Approved->value)->sum('amount'),
                (float) $uEx->where('status', TransactionStatus::Pending->value)->sum('amount'),
                (float) $uFr->where('status', TransactionStatus::Approved->value)->sum('amount'),
                $uIn->count() + $uEx->count() + $uFr->count(),
                "=IF(\$C\${$expectedUserTotalRow}>0,C{$r}/\$C\${$expectedUserTotalRow},0)",
            ];
        }

        $this->userEndRow   = count($rows);
        $this->userTotalRow = $this->userEndRow + 1;
        $uS = $this->userStartRow;
        $uE = $this->userEndRow;

        $rows[] = [
            'GRAND TOTAL',
            "=SUM(B{$uS}:B{$uE})",
            "=SUM(C{$uS}:C{$uE})",
            "=SUM(D{$uS}:D{$uE})",
            "=SUM(E{$uS}:E{$uE})",
            "=SUM(F{$uS}:F{$uE})",
            "=IF(C{$this->userTotalRow}>0,1,0)",
        ];

        // ── PIVOT 3: Pemasukan per Kategori (jika dipilih) ───────
        if (in_array('income', $this->categories, true)) {
            $rows[] = ['', '', '', '', '', '', ''];
            $rows[] = ['PIVOT 3 — PEMASUKAN PER KATEGORI', '', '', '', '', '', ''];
            $rows[] = ['Kategori Pemasukan', 'Jumlah Transaksi', 'Total Nominal', 'Rata-rata', 'Porsi %', '', ''];
            $this->catHeaderRow = count($rows);
            $this->catStartRow  = $this->catHeaderRow + 1;

            $cases = IncomeCategory::cases();
            $expectedCatTotalRow = $this->catStartRow + count($cases);

            foreach ($cases as $case) {
                $r       = count($rows) + 1;
                $matched = $this->incomes->where('category', $case->value);
                $cnt     = $matched->count();
                $sum     = (float) $matched->sum('amount');

                $rows[] = [
                    $case->label(),
                    $cnt,
                    $sum,
                    "=IF(B{$r}>0,C{$r}/B{$r},0)",
                    "=IF(\$C\${$expectedCatTotalRow}>0,C{$r}/\$C\${$expectedCatTotalRow},0)",
                    '',
                    '',
                ];
            }

            $this->catEndRow   = count($rows);
            $this->catTotalRow = $this->catEndRow + 1;
            $cS = $this->catStartRow;
            $cE = $this->catEndRow;

            $rows[] = [
                'GRAND TOTAL',
                "=SUM(B{$cS}:B{$cE})",
                "=SUM(C{$cS}:C{$cE})",
                "=IF(B{$this->catTotalRow}>0,C{$this->catTotalRow}/B{$this->catTotalRow},0)",
                "=IF(C{$this->catTotalRow}>0,1,0)",
                '',
                '',
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $rupiah = '"Rp "#,##0;[Red]"(Rp "#,##0")"';
        $percent = '0.0%';

        // Banner
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A1:G1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '146C43']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->getStyle('A2:G2')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 10, 'color' => ['rgb' => 'D1E7DD']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '198754']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // KPI Block
        $sheet->mergeCells('A4:G4');
        $sheet->getStyle('A4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '146C43']],
        ]);
        $sheet->getStyle('A5:G5')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '495057']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('A6:G6')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '146C43']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8F9FA']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DEE2E6']]],
        ]);
        $sheet->getStyle('A6:E6')->getNumberFormat()->setFormatCode($rupiah);
        $sheet->getStyle('F6')->getNumberFormat()->setFormatCode($percent);
        $sheet->getStyle('G6')->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getRowDimension(6)->setRowHeight(24);

        // Style Pivot 1 (Monthly)
        $this->stylePivotSection($sheet, $this->monthlyHeaderRow, $this->monthlyStartRow, $this->monthlyEndRow, $this->monthlyTotalRow, 'G');
        $sheet->getStyle("B{$this->monthlyStartRow}:F{$this->monthlyTotalRow}")->getNumberFormat()->setFormatCode($rupiah);
        $sheet->getStyle("G{$this->monthlyStartRow}:G{$this->monthlyTotalRow}")->getNumberFormat()->setFormatCode($percent);

        // Style Pivot 2 (Per User)
        $this->stylePivotSection($sheet, $this->userHeaderRow, $this->userStartRow, $this->userEndRow, $this->userTotalRow, 'G');
        $sheet->getStyle("B{$this->userStartRow}:E{$this->userTotalRow}")->getNumberFormat()->setFormatCode($rupiah);
        $sheet->getStyle("F{$this->userStartRow}:F{$this->userTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("G{$this->userStartRow}:G{$this->userTotalRow}")->getNumberFormat()->setFormatCode($percent);

        // Style Pivot 3 (Income Categories)
        if ($this->catHeaderRow > 0) {
            $this->stylePivotSection($sheet, $this->catHeaderRow, $this->catStartRow, $this->catEndRow, $this->catTotalRow, 'E');
            $sheet->getStyle("B{$this->catStartRow}:B{$this->catTotalRow}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("C{$this->catStartRow}:D{$this->catTotalRow}")->getNumberFormat()->setFormatCode($rupiah);
            $sheet->getStyle("E{$this->catStartRow}:E{$this->catTotalRow}")->getNumberFormat()->setFormatCode($percent);
        }

        $sheet->getDefaultRowDimension()->setRowHeight(19);
        $sheet->freezePane('A4');

        return [];
    }

    private function stylePivotSection(Worksheet $sheet, int $headerRow, int $startRow, int $endRow, int $totalRow, string $lastCol): void
    {
        $titleRow = $headerRow - 1;
        $sheet->mergeCells("A{$titleRow}:{$lastCol}{$titleRow}");
        $sheet->getStyle("A{$titleRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '146C43']],
        ]);

        // Table Header
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '198754']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        // Data Rows
        for ($r = $startRow; $r <= $endRow; $r++) {
            $bg = ($r % 2 === 0) ? 'FFFFFF' : 'F8F9FA';
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'font'    => ['size' => 9],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E9ECEF']]],
            ]);
            $sheet->getStyle("B{$r}:{$lastCol}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        // Grand Total Row
        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
            'font'    => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0A5C36']],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D1E7DD']],
            'borders' => [
                'top'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '198754']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '198754']],
            ],
        ]);
        $sheet->getStyle("B{$totalRow}:{$lastCol}{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($totalRow)->setRowHeight(22);
    }
}
