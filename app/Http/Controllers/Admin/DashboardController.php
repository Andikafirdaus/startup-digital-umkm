<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard awal admin.
     * Hanya menghitung ringkasan produk dan kategori yang sudah ada datanya.
     * Statistik transaksi (pesanan, pembayaran, laporan) belum ada di tahap ini.
     */
    public function index(): View
    {
        $stats = [
            'total_products'   => Product::count(),
            'active_products'  => Product::where('is_active', true)->count(),
            'low_stock_count'  => Product::where('sales_type', Product::SALES_TYPE_STOCK)
                                         ->whereNotNull('stock')
                                         ->where('stock', '<=', 5)
                                         ->count(),
            'total_categories' => Category::count(),
            'active_categories'=> Category::where('is_active', true)->count(),
            'pending_orders'   => \App\Models\Order::where('status', \App\Models\Order::STATUS_PENDING_PAYMENT)->count(),
            'awaiting_payment' => \App\Models\Order::whereIn('status', [\App\Models\Order::STATUS_PAYMENT_REVIEW, \App\Models\Order::STATUS_PAYMENT_REJECTED])->count(),
            'processing_orders'=> \App\Models\Order::whereIn('status', [\App\Models\Order::STATUS_PROCESSING, \App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_PAYMENT_VERIFIED])->count(),
            'total_orders'     => \App\Models\Order::count(),
        ];

        // Produk dengan stok menipis (maksimal 5 item untuk widget)
        $lowStockProducts = Product::where('sales_type', Product::SALES_TYPE_STOCK)
            ->whereNotNull('stock')
            ->where('stock', '<=', 5)
            ->with('category')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'lowStockProducts'));
    }
}
