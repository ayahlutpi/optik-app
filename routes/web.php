<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalePaymentController;


Route::get('/sales-orders/{salesOrder}/print', [SalesOrderController::class, 'printPdf'])->name('sales_orders.print');

Route::get('/', function () {
    return view('welcome');
});

Route::get('/sales/{sale}/print', [SaleController::class, 'printPdf'])->name('sales.print');

Route::get('/payments/{payment}/print', [SalePaymentController::class, 'printReceipt'])->name('payments.print');