<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Refund;
use App\Services\UmkmReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(UmkmReportService $service): View
    {
        $counts = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $actionItems = [
            ['label' => 'COD menunggu konfirmasi', 'count' => $counts[Order::STATUS_AWAITING_CONFIRMATION] ?? 0,
             'link' => route('admin.orders.index', ['tab' => 'awaiting_verification'])],
            ['label' => 'Bukti bayar menunggu verifikasi', 'count' => $counts[Order::STATUS_PAYMENT_REVIEW] ?? 0,
             'link' => route('admin.orders.index', ['tab' => 'awaiting_verification'])],
            ['label' => 'Pengajuan pembatalan', 'count' => ($counts[Order::STATUS_CANCELLATION_REQUESTED] ?? 0),
             'link' => route('admin.orders.index', ['tab' => 'cancellation_requested'])],
            ['label' => 'Pengajuan refund', 'count' => Refund::where('status', Refund::STATUS_REQUESTED)->count(),
             'link' => route('admin.refunds.index')],
            ['label' => 'Dikonfirmasi, belum diteruskan', 'count' => Order::where('status', Order::STATUS_CONFIRMED)->whereNull('forwarded_at')->count(),
             'link' => route('admin.orders.index', ['tab' => 'processing'])],
            ['label' => 'Menunggu pembayaran pembeli', 'count' => ($counts[Order::STATUS_PENDING_PAYMENT] ?? 0),
             'link' => route('admin.orders.index', ['tab' => 'pending_payment'])],
            ['label' => 'Stok menipis', 'count' => Product::where('sales_type', Product::SALES_TYPE_STOCK)
                ->whereNotNull('stock')->where('stock', '<=', 5)->count(),
             'link' => route('admin.products.index')],
        ];
        $lowStockProducts = Product::where('sales_type', Product::SALES_TYPE_STOCK)
            ->whereNotNull('stock')
            ->where('stock', '<=', 5)
            ->with('category')
            ->take(5)
            ->get();

        $dashboard = $service->dashboardSummary();

        return view('admin.dashboard', compact('actionItems', 'lowStockProducts', 'dashboard'));
    }
}
