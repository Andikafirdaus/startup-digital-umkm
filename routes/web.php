<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeliverySettingsController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\DeliveryLocationController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RefundController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Toples Lokal
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. RUTE PUBLIK (Dapat diakses tanpa login)
// =========================================================================

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [ProductCatalogController::class, 'index'])->name('products.index');
Route::get('/produk/{slug}', [ProductCatalogController::class, 'show'])->name('products.show');

Route::get('/cara-pesan', function () {
    return view('pages.how-to-order');
})->name('how-to-order');

Route::get('/tentang', function () {
    return view('pages.about');
})->name('about');

Route::get('/jual-produkmu', function () {
    return view('pages.sell-with-us');
})->name('sell-with-us');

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
    // Keranjang Belanja (Fitur 1)
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // Checkout (Fitur 2)
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    // Riwayat & Status Pesanan (Fitur 4)
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/received', [OrderController::class, 'received'])->name('orders.received');
    Route::post('/orders/{order}/proof', [OrderController::class, 'uploadProof'])->name('orders.upload-proof');
    Route::get('/orders/{order}/proof', [OrderController::class, 'proof'])->name('orders.proof');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/cancellation', [OrderController::class, 'requestCancellation'])->name('orders.request-cancellation');

    Route::post('/orders/{order}/refund', [RefundController::class, 'store'])->name('orders.refund');
    Route::get('/refunds/{refund}/proof', [RefundController::class, 'proof'])->name('refunds.proof');

    // Profil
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

        Route::get('/refunds', [App\Http\Controllers\Admin\RefundController::class, 'index'])->name('refunds.index');
        Route::get('/refunds/{refund}', [App\Http\Controllers\Admin\RefundController::class, 'show'])->name('refunds.show');
        Route::post('/refunds/{refund}', [App\Http\Controllers\Admin\RefundController::class, 'update'])->name('refunds.update');

        // Dashboard Admin
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Kelola Kategori (tidak ada destroy permanen)
        Route::patch('/categories/{category}/toggle-status', [AdminCategoryController::class, 'toggleStatus'])
            ->name('categories.toggle-status');
        Route::resource('categories', AdminCategoryController::class)->except(['show', 'destroy']);

        Route::patch('/umkms/{umkm}/toggle-status', [\App\Http\Controllers\Admin\UmkmController::class, 'toggleStatus'])->name('umkms.toggle-status');
        Route::resource('umkms', \App\Http\Controllers\Admin\UmkmController::class)->except(['show', 'destroy']);

        // Kelola Produk (tidak ada destroy permanen)
        Route::patch('/products/{product}/toggle-status', [AdminProductController::class, 'toggleStatus'])
            ->name('products.toggle-status');
        Route::resource('products', AdminProductController::class)->except(['show', 'destroy']);

        Route::prefix('laporan')->name('reports.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\ReportController::class, 'export'])->name('export');
            Route::get('/umkm/{umkm}', [\App\Http\Controllers\Admin\ReportController::class, 'show'])->name('show');
            Route::post('/umkm/{umkm}', [\App\Http\Controllers\Admin\ReportController::class, 'settle'])->name('settle');
        });

        // Kelola Pesanan & Verifikasi Pembayaran (Fitur 5)
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/proof', [AdminOrderController::class, 'proof'])->name('orders.proof');
        Route::post('/orders/{order}/forwarded', [AdminOrderController::class, 'markForwarded'])->name('orders.forwarded');
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/payment', [AdminOrderController::class, 'updatePayment'])->name('orders.payment');
        Route::post('/orders/{order}/cancellation', [AdminOrderController::class, 'handleCancellation'])->name('orders.cancellation');
        Route::post('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/orders/{order}/cod-confirmation', [AdminOrderController::class, 'codConfirmation'])->name('orders.cod-confirmation');

        Route::patch('/delivery-settings/payment', [DeliverySettingsController::class, 'updatePayment'])->name('delivery-settings.payment');
        Route::patch('/delivery-settings/markup', [DeliverySettingsController::class, 'updateMarkup'])->name('delivery-settings.markup');

        // Pengaturan Pengiriman: lokasi toko & zona ongkir
        Route::get('/delivery-settings', [DeliverySettingsController::class, 'index'])->name('delivery-settings.index');
        Route::patch('/delivery-settings/store', [DeliverySettingsController::class, 'updateStore'])->name('delivery-settings.store');
        Route::post('/delivery-settings/zones', [DeliverySettingsController::class, 'storeZone'])->name('delivery-settings.zones.store');
        Route::patch('/delivery-settings/zones/{zone}', [DeliverySettingsController::class, 'updateZone'])->name('delivery-settings.zones.update');
        Route::delete('/delivery-settings/zones/{zone}', [DeliverySettingsController::class, 'destroyZone'])->name('delivery-settings.zones.destroy');
        Route::post('/delivery-settings/reverse-geocode', [DeliverySettingsController::class, 'reverseGeocodeStore'])->name('delivery-settings.reverse-geocode');
        Route::post('/delivery-settings/search-address', [DeliverySettingsController::class, 'searchStoreAddress'])->name('delivery-settings.search-address');
    });

Route::prefix('api')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/delivery/location', DeliveryLocationController::class.'@index')
            ->name('api.delivery.location');
        Route::post('/delivery/location', DeliveryLocationController::class.'@locate')
            ->name('api.delivery.locate');
        Route::post('/delivery/distance', DeliveryLocationController::class.'@distance')
            ->name('api.delivery.distance');
    });

// Rute autentikasi Laravel Breeze
require __DIR__.'/auth.php';
