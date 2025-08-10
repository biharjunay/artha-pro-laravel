<?php

use App\Exports\ProductExport;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('products/export', [\App\Http\Controllers\ProductController::class, 'export']);
Route::get('transactions/export', [\App\Http\Controllers\TransactionController::class, 'export']);
