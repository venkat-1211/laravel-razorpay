<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


use App\Http\Controllers\RazorpayController;

Route::get('/payment', [RazorpayController::class, 'index'])->name('payment.page');
Route::post('/payment/verify', [RazorpayController::class, 'verify'])->name('payment.verify');

Route::post('/create-order', [RazorpayController::class, 'createOrderAjax'])->name('create.order.ajax');

Route::get('/check-all-payment-status', [RazorpayController::class, 'checkAllPaymentStatus'])->name('check-all-payment-status');

