<?php

namespace App\Exports\Sheets;

use App\Enums\IncomeCategory;
use App\Enums\TransactionStatus;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionDetailSheet implements FromArray, WithStyles, WithTitle, WithColumnWidths
{
    private int $dataStartRow = 5;
    private int $dataEndRow   = 4;
    private int $totalRow     = 5;

    public function __construct(
        private string $type, // 'income' | 'expense' | 'fund'
        private string $sheetTitle,
        private string $periodLabel,
        private Collection $items,
    ) {}

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 6,   // No
            'B' => 16,  // Tanggal
            'C' => 22,  // Pengguna
            'D' => 42,  // Keterangan / Alasan
            'E' => 18,  // Kategori / Status
            'F' => 20,  // Jumlah
        ];
    }

    public function array(): array
    {
        $rows = [];
        $rows[] = ['DATA ' . strtoupper($this->sheetTitle), '', '', '', '', ''];
        $rows[] = ['Periode: ' . $this->periodLabel . ' | Total Data: ' . $this->items->count(), '', '', '', '', ''];
        $rows[] = ['', '', '', '', '', ''];

        $fifthHeader = $this->type === 'income' ? 'Kategori' : 'Status';
        $descHeader  = $this->type === 'fund' ? 'Alasan Pengajuan' : 'Keterangan';

        $rows[] = ['No', 'Tanggal', 'Pengguna', $descHeader, $fifthHeader, 'Jumlah'];
        $this->dataStartRow = 5;

        foreach ($this->items->values() as $idx => $item) {
            if ($this->type === 'income') {
                $date  = $item->date->format('d M Y');
                $desc  = $item->description;
                $meta  = IncomeCategory::tryFrom($item->category)?->label() ?? ucfirst($item->category);
                $amt   = (float) $item->amount;
            } elseif ($this->type === 'expense') {
                $date  = $item->date->format('d M Y');
                $desc  = $item->description;
                $meta  = TransactionStatus::tryFrom($item->status)?->label() ?? ucfirst($item->status);
                $amt   = (float) $item->amount;
            } else {
                $date  = $item->created_at->format('d M Y');
                $desc  = $item->reason;
                $meta  = TransactionStatus::tryFrom($item->status)?->label() ?? ucfirst($item->status);
                $amt   = (float) $item->amount;
            }

            $rows[] = [
                $idx + 1,
                $date,
                $item->user->name ?? '-',
                $desc,
                $meta,
                $amt,
            ];
        }

        $this->dataEndRow = count($rows);
        $this->totalRow   = $this->dataEndRow + 1;

        $formula = $this->dataEndRow >= $this->dataStartRow
            ? "=SUM(F{$this->dataStartRow}:F{$this->dataEndRow})"
            : 0;

        $rows[] = ['', '', '', '', 'TOTAL', $formula];

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $accent = match ($this->type) {
            'income'  => '198754',
            'expense' => 'DC3545',
            default   => '0D6EFD',
        };

        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');

        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => $accent]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '6C757D']],
        ]);

        // Column Headers
        $sheet->getStyle('A4:F4')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $accent]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        if ($this->dataEndRow >= $this->dataStartRow) {
            for ($r = $this->dataStartRow; $r <= $this->dataEndRow; $r++) {
                $bg = ($r % 2 === 0) ? 'F8F9FA' : 'FFFFFF';
                $sheet->getStyle("A{$r}:F{$r}")->applyFromArray([
                    'font'    => ['size' => 9],
                    'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E9ECEF']]],
                ]);
            }

            $sheet->getStyle("A{$this->dataStartRow}:A{$this->dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$this->dataStartRow}:E{$this->dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$this->dataStartRow}:F{$this->dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $sheet->setAutoFilter("A4:F{$this->dataEndRow}");
        }

        // Total Row
        $sheet->getStyle("A{$this->totalRow}:F{$this->totalRow}")->applyFromArray([
            'font'    => ['bold' => true, 'size' => 10],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
            'borders' => [
                'top'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $accent]],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => $accent]],
            ],
        ]);
        $sheet->getStyle("E{$this->totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$this->totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$this->dataStartRow}:F{$this->totalRow}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

        $sheet->getDefaultRowDimension()->setRowHeight(19);
        $sheet->freezePane('A5');

        return [];
    }
}
