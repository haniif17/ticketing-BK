<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\HistoriesController;
use App\Http\Controllers\Admin\TiketController;
use App\Http\Controllers\Admin\TipeTiketController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\EventController as UserEventController;
use App\Http\Controllers\User\HomeController;
use App\Http\Controllers\User\OrderController;
use Illuminate\Support\Facades\Route;

// Homepage pembeli (Module 12)
Route::get('/', [HomeController::class, 'index'])->name('home');

// Detail event untuk pembeli (Module 13)
Route::get('/events/{event}', [UserEventController::class, 'show'])->name('events.show');

// Dashboard bawaan Breeze (Module 4)
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Order tiket & riwayat pembelian (Module 14) - wajib login
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
});

// Halaman admin (Module 6 - 11) - hanya role admin
Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Category Management
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    // Event Management
    Route::resource('events', AdminEventController::class);

    // Tiket Management
    Route::resource('tickets', TiketController::class)->only(['store', 'update', 'destroy']);

    // Histories
    Route::get('/histories', [HistoriesController::class, 'index'])->name('histories.index');
    Route::get('/histories/{id}', [HistoriesController::class, 'show'])->name('histories.show');

    // SOAL 2 - Manajemen Tipe Tiket (CRUD)
    Route::resource('ticket-types', TipeTiketController::class)->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/auth.php';
