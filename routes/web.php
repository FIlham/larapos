<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

$isProduction = app()->environment('production');

Route::get('/', function () {
    return redirect()->route('customer.index');
});

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');

$customerMiddleware = $isProduction ? ['throttle:60,1'] : [];

Route::prefix('customer')->name('customer.')->group(function () use ($customerMiddleware) {
    Route::get('/', [CustomerController::class, 'index'])->name('index')->middleware($customerMiddleware);
    Route::post('/cart/add', [CustomerController::class, 'addToCart'])->name('cart.add');
    Route::post('/cart/update/{productId}', [CustomerController::class, 'updateCart'])->name('cart.update');
    Route::delete('/cart/remove/{productId}', [CustomerController::class, 'removeFromCart'])->name('cart.remove');
    Route::delete('/cart/clear', [CustomerController::class, 'clearCart'])->name('cart.clear');
    Route::get('/cart', [CustomerController::class, 'cart'])->name('cart');
    Route::post('/checkout', [CustomerController::class, 'checkout'])->name('checkout');
    Route::get('/payment/{transaction}', [CustomerController::class, 'payment'])->name('payment');
    Route::post('/payment/{transaction}/check', [CustomerController::class, 'checkPayment'])->name('payment.check');
    Route::post('/payment/webhook', [CustomerController::class, 'paymentWebhook'])->name('payment.webhook');
    Route::get('/success/{transaction}', [CustomerController::class, 'success'])->name('success');
    Route::get('/order/{transaction}', [CustomerController::class, 'order'])->name('order');
    Route::get('/invoice/{transaction}', [CustomerController::class, 'printInvoice'])->name('invoice');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');

    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::resource('categories', CategoryController::class);
        Route::resource('products', ProductController::class);
    });

    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('/cart/add', [PosController::class, 'addToCart'])->name('cart.add');
        Route::post('/cart/update/{productId}', [PosController::class, 'updateCart'])->name('cart.update');
        Route::delete('/cart/remove/{productId}', [PosController::class, 'removeFromCart'])->name('cart.remove');
        Route::delete('/cart/clear', [PosController::class, 'clearCart'])->name('cart.clear');
        Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
        Route::get('/transaction/{transaction}/qris', [PosController::class, 'showQris'])->name('qris');
        Route::get('/transaction/{transaction}/invoice', [PosController::class, 'showInvoice'])->name('invoice');
    });

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
});
