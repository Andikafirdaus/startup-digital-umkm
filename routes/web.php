<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Mama Dika
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. RUTE PUBLIK (Dapat diakses tanpa login)
// =========================================================================

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [ProductCatalogController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}', [ProductCatalogController::class, 'show'])->name('products.show');

// Redirect bawaan /dashboard ke beranda untuk pembeli atau ke admin.dashboard untuk admin
Route::get('/dashboard', function () {
    if (auth()->user()?->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('home');
})->middleware(['auth'])->name('dashboard');

// =========================================================================
// 2. RUTE CUSTOMER TERAUTENTIKASI
// =========================================================================

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =========================================================================
// 3. RUTE ADMIN (Prefix /admin, middleware auth & admin)
// =========================================================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        // Dashboard Admin
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Kelola Kategori (tidak ada destroy permanen)
        Route::patch('/categories/{category}/toggle-status', [AdminCategoryController::class, 'toggleStatus'])
            ->name('categories.toggle-status');
        Route::resource('categories', AdminCategoryController::class)->except(['show', 'destroy']);

        // Kelola Produk (tidak ada destroy permanen)
        Route::patch('/products/{product}/toggle-status', [AdminProductController::class, 'toggleStatus'])
            ->name('products.toggle-status');
        Route::resource('products', AdminProductController::class)->except(['show', 'destroy']);
    });

// Rute autentikasi Laravel Breeze
require __DIR__.'/auth.php';

