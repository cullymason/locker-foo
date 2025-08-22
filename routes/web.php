<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    
    // Protected by OrderUnlocked middleware
    Route::middleware(['order.unlocked'])->group(function () {
        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    });
    
    // Locked page (no middleware needed)
    Route::get('orders/{order}/locked', [OrderController::class, 'locked'])->name('orders.locked');
});

Route::post('orders/{order}/lock', [App\Http\Controllers\LockController::class, 'store'])->name('orders.lock.store');
Route::delete('orders/{order}/lock', [App\Http\Controllers\LockController::class, 'destroy'])->name('orders.lock.destroy');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
