<?php

namespace App\Services;

use App\Models\Party;
use App\Models\Product;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Shared styling + sheet builders for DukanIQ's branded Excel reports, used
 * both by the combined "everything" export and by the standalone
 * single-module exports (Stock, Udhari).
 */
class SpreadsheetReportService
{
    public function palette(): array
    {
        return [
            'green' => '059669',
            'greenDark' => '047857',
            'greenLight' => 'ECFDF5',
            'greenText' => '047857',
            'rose' => 'E11D48',
            'roseDark' => 'BE123C',
            'roseLight' => 'FFF1F2',
            'roseText' => 'BE123C',
            'stoneLight' => 'FAFAF9',
            'stoneBorder' => 'E7E5E4',
            'stoneText' => '78716C',
        ];
    }

    /**
     * @param Collection<int, Product> $products
     */
    public function writeStockSheet(Spreadsheet $spreadsheet, Collection $products, bool $asNewSheet = true): void
    {
        $palette = $this->palette();

        $sheet = $asNewSheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        $sheet->setTitle('Stock');

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(15);
        $sheet->getColumnDimension('D')->setWidth(12);
        $sheet->getColumnDimension('E')->setWidth(18);

        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'DukanIQ — Stock Report');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['green']);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', 'Generated ' . now()->format('d M Y, h:i A'));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['greenDark']);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headerRow = 4;
        $headers = ['Product', 'Cost Price (₹)', 'Sell Price (₹)', 'Quantity', 'Stock Value (₹)'];
        foreach (['A', 'B', 'C', 'D', 'E'] as $i => $col) {
            $sheet->setCellValue("{$col}{$headerRow}", $headers[$i]);
        }
        $sheet->getStyle("A{$headerRow}:E{$headerRow}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$headerRow}:E{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['green']);

        $row = $headerRow + 1;
        $totalValue = 0.0;

        foreach ($products as $product) {
            $value = $product->stockValue();
            $totalValue += $value;

            $sheet->setCellValueExplicit("A{$row}", $product->name, DataType::TYPE_STRING);
            $sheet->setCellValue("B{$row}", (float) $product->cost_price);
            $sheet->setCellValue("C{$row}", (float) $product->sell_price);
            $sheet->setCellValue("D{$row}", $product->quantity);
            $sheet->setCellValue("E{$row}", $value);
            $sheet->getStyle("B{$row}:C{$row}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');

            if ($product->isLowStock()) {
                $sheet->getStyle("A{$row}:E{$row}")->getFont()->getColor()->setRGB('D97706');
            }

            $row++;
        }

        $lastDataRow = $row - 1;

        if ($lastDataRow >= $headerRow + 1) {
            $sheet->getStyle("A{$headerRow}:E{$lastDataRow}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB($palette['stoneBorder']);
        } else {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'No products yet.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB($palette['stoneText']);
            $row++;
        }

        $totalRow = $row + 1;
        $sheet->mergeCells("A{$totalRow}:D{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL STOCK VALUE');
        $sheet->setCellValue("E{$totalRow}", $totalValue);
        $sheet->getStyle("E{$totalRow}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');
        $sheet->getStyle("A{$totalRow}:E{$totalRow}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$totalRow}:E{$totalRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['green']);
        $sheet->getRowDimension($totalRow)->setRowHeight(24);

        $sheet->getStyle("A1:E{$totalRow}")->getFont()->setName('Calibri');
    }

    /**
     * @param Collection<int, Party> $parties
     */
    public function writeUdhariSheet(Spreadsheet $spreadsheet, Collection $parties, array $totals, bool $asNewSheet = true): void
    {
        $palette = $this->palette();

        $sheet = $asNewSheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        $sheet->setTitle('Udhari');

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(16);

        $sheet->mergeCells('A1:D1');
        $sheet->setCellValue('A1', 'DukanIQ — Udhari Report');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['green']);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sheet->mergeCells('A2:D2');
        $sheet->setCellValue('A2', 'Generated ' . now()->format('d M Y, h:i A'));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['greenDark']);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headerRow = 4;
        $headers = ['Party', 'Phone', 'Balance (₹)', 'Status'];
        foreach (['A', 'B', 'C', 'D'] as $i => $col) {
            $sheet->setCellValue("{$col}{$headerRow}", $headers[$i]);
        }
        $sheet->getStyle("A{$headerRow}:D{$headerRow}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$headerRow}:D{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['green']);

        $row = $headerRow + 1;

        foreach ($parties as $party) {
            $balance = $party->balance();
            $status = $balance == 0 ? 'Settled' : ($balance > 0 ? 'Owes You' : 'You Owe');

            $sheet->setCellValueExplicit("A{$row}", $party->name, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $party->phone ?? '-', DataType::TYPE_STRING);
            $sheet->setCellValue("C{$row}", abs($balance));
            $sheet->setCellValue("D{$row}", $status);
            $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');
            $sheet->getStyle("D{$row}")->getFont()->setBold(true)->getColor()->setRGB(
                $balance > 0 ? $palette['greenText'] : ($balance < 0 ? $palette['roseText'] : $palette['stoneText'])
            );

            $row++;
        }

        $lastDataRow = $row - 1;

        if ($lastDataRow >= $headerRow + 1) {
            $sheet->getStyle("A{$headerRow}:D{$lastDataRow}")->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB($palette['stoneBorder']);
        } else {
            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", 'No parties yet.');
            $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB($palette['stoneText']);
            $row++;
        }

        $summaryRow = $row + 1;
        $sheet->setCellValue("A{$summaryRow}", 'Total Receivable');
        $sheet->setCellValue("C{$summaryRow}", $totals['receivable']);
        $sheet->getStyle("C{$summaryRow}")->getNumberFormat()->setFormatCode('"₹"#,##0.00');
        $sheet->getStyle("A{$summaryRow}:C{$summaryRow}")->getFont()->setBold(true)->getColor()->setRGB($palette['greenText']);
        $sheet->getStyle("A{$summaryRow}:D{$summaryRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['greenLight']);

        $sheet->setCellValue('A' . ($summaryRow + 1), 'Total Payable');
        $sheet->setCellValue('C' . ($summaryRow + 1), $totals['payable']);
        $sheet->getStyle('C' . ($summaryRow + 1))->getNumberFormat()->setFormatCode('"₹"#,##0.00');
        $sheet->getStyle('A' . ($summaryRow + 1) . ':C' . ($summaryRow + 1))->getFont()->setBold(true)->getColor()->setRGB($palette['roseText']);
        $sheet->getStyle('A' . ($summaryRow + 1) . ':D' . ($summaryRow + 1))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($palette['roseLight']);

        $netRow = $summaryRow + 2;
        $sheet->setCellValue("A{$netRow}", 'NET POSITION');
        $sheet->setCellValue("C{$netRow}", $totals['net']);
        $sheet->getStyle("C{$netRow}")->getNumberFormat()->setFormatCode('"₹"#,##0.00;-"₹"#,##0.00');
        $sheet->getStyle("A{$netRow}:D{$netRow}")->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$netRow}:D{$netRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(
            $totals['net'] >= 0 ? $palette['green'] : $palette['rose']
        );
        $sheet->getRowDimension($netRow)->setRowHeight(24);

        $sheet->getStyle("A1:D{$netRow}")->getFont()->setName('Calibri');
    }
}
