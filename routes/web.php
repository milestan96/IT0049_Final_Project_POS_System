
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StaffController;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'products.index' : 'login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::resource('products', ProductController::class)->except(['show']);
    Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore');

    Route::resource('customers', CustomerController::class)->except(['show']);
    Route::resource('staff', StaffController::class)->except(['show'])->parameters(['staff' => 'staff']);
    Route::patch('/staff/{staff}/restore', [StaffController::class, 'restore'])->name('staff.restore');

    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
});
