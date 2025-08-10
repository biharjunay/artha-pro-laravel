<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FunelingController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductDetailController;
use App\Http\Controllers\ProductPriceController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);

Route::middleware('auth:api')->group(function () {
    Route::get('products/export', [ProductController::class, 'export']);
    Route::resource('products', ProductController::class)->only(['index', 'store', 'update', 'destroy', 'show']);
    Route::resource('categories', ProductCategoryController::class)->only(['index', 'store', 'update', 'destroy', 'show']);
    Route::resource('funelings', FunelingController::class)->only(['index', 'store', 'update', 'destroy', 'show']);
    Route::resource('resources', ResourceController::class)->only(['index', 'store', 'update', 'destroy', 'show']);
    Route::resource('payment-methods', PaymentMethodController::class)->only(['index', 'store', 'update', 'destroy', 'show']);

    Route::get('transactions/export', [TransactionController::class, 'export']);
    Route::get('transactions/total', [TransactionController::class, 'total']);
    Route::get('transactions/summary', [TransactionController::class, 'transactionSummary']);
    Route::resource('transactions', TransactionController::class)->only(['index', 'store', 'update', 'destroy', 'show']);

    Route::resource('product-details', ProductDetailController::class);
    Route::prefix('product-prices')->group(function () {
        Route::resource('/', ProductPriceController::class)->parameters([
            '' => 'product_price',
        ])->only(['index', 'store', 'update', 'destroy', 'show']);
        Route::post('get-product-price', [ProductPriceController::class, 'get_product_price']);
    });
});
