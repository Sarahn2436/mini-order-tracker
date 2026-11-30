<?php

use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerBasketController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SupportChatController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', function (): RedirectResponse|View {
    if (Auth::guard('web')->check()) {
        return redirect()->route('dashboard');
    }

    if (Auth::guard('customer')->check()) {
        return redirect()->route('products.index');
    }

    return view('auth.choose');
})->name('login.choice');

Route::get('/customer/login', [CustomerAuthController::class, 'create'])->name('customer.login');
Route::post('/customer/login', [CustomerAuthController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('customer.login.store');
Route::get('/customer/register', [CustomerAuthController::class, 'register'])->name('customer.register');
Route::post('/customer/register', [CustomerAuthController::class, 'storeRegistration'])
    ->middleware('throttle:5,1')
    ->name('customer.register.store');
Route::post('/customer/logout', [CustomerAuthController::class, 'destroy'])
    ->middleware('auth:customer')
    ->name('customer.logout');

Route::middleware('auth:web,customer')->group(function (): void {
    Route::view('/Products', 'products.index')->name('products.index');
});

Route::middleware('auth:web')->group(function (): void {
    Route::get('/Dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/Orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::get('/Orders/updates', [OrderController::class, 'updates'])->middleware('throttle:60,1')->name('orders.updates');
    Route::get('/Orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::get('/Orders/export', [OrderController::class, 'export'])->name('orders.export');
    Route::post('/Orders', [OrderController::class, 'store'])->name('orders.store');
    Route::put('/Orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('/Orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    Route::get('/Orders', [OrderController::class, 'index'])->name('orders');
    Route::get('/Support', [SupportChatController::class, 'adminIndex'])->name('support.index');
    Route::get('/Support/conversations', [SupportChatController::class, 'conversations'])
        ->middleware('throttle:120,1')
        ->name('support.conversations');
    Route::get('/Support/conversations/{customer}/messages', [SupportChatController::class, 'adminMessages'])
        ->middleware('throttle:120,1')
        ->name('support.admin.messages');
    Route::post('/Support/conversations/{customer}/messages', [SupportChatController::class, 'storeAdminMessage'])
        ->middleware('throttle:30,1')
        ->name('support.admin.messages.store');

    Route::resource('customers', CustomerController::class)
        ->except(['show']);
});

Route::middleware('auth:customer')->group(function (): void {
    Route::get('/customer/support/messages', [SupportChatController::class, 'customerMessages'])
        ->middleware('throttle:120,1')
        ->name('customer.support.messages');
    Route::post('/customer/support/messages', [SupportChatController::class, 'storeCustomerMessage'])
        ->middleware('throttle:30,1')
        ->name('customer.support.messages.store');
    Route::get('/customer/basket', [CustomerBasketController::class, 'index'])->name('customer.basket');
    Route::post('/customer/basket/items', [CustomerBasketController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('customer.basket.store');
    Route::put('/customer/basket/items/{cartItem}', [CustomerBasketController::class, 'update'])->name('customer.basket.update');
    Route::delete('/customer/basket/items/{cartItem}', [CustomerBasketController::class, 'destroy'])->name('customer.basket.destroy');
    Route::post('/customer/basket/checkout', [CustomerBasketController::class, 'checkout'])
        ->middleware('throttle:10,1')
        ->name('customer.basket.checkout');
    Route::get('/customer/orders', [CustomerOrderController::class, 'index'])->name('customer.orders');
});
