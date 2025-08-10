<?php

namespace App\Exports;

use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromView;

class TransactionExport implements FromView
{
    public function view(): \Illuminate\Contracts\View\View
    {
        $rows = Transaction::with(['transaction_items.product', 'transaction_items.product_detail', 'resource', 'payment_method', 'funeling'])->get();
        return view('exports.transaction', compact('rows'));
    }
}
