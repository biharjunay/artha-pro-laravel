<?php

namespace App\Exports;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductExport implements FromView, WithStyles, WithEvents, ShouldAutoSize
{
    public function view(): View
    {
        $rows = Product::with(['category', 'product_details.product_prices', 'product_prices'])->get();
//        dd($rows->toArray());
        return view('exports.product', compact('rows'));
    }

    public function styles(Worksheet $sheet)
    {
        return [
            'F' => ['alignment' => ['wrapText' => true]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                foreach (range(1, 100) as $row) {
                    $event->sheet->getDelegate()->getRowDimension($row)->setRowHeight(-1); // -1: auto height
                }
                $event->sheet->getDelegate()->getStyle('A1:Z100')->getAlignment()->setWrapText(true);
            },
        ];
    }
}
