<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Halaman beranda publik Toples Lokal.
     * Menampilkan hero, produk rekomendasi, best seller, informasi layanan, dan tentang kami.
     * Hanya menampilkan produk aktif yang memiliki kategori aktif.
     */
    public function index(): View
    {
        // Query dasar: produk aktif & kategori aktif
        $baseQuery = fn () => Product::purchasable()->with(['category', 'umkm:id,name,region']);

        // Produk Rekomendasi
        $recommendedProducts = $baseQuery()
            ->where('is_recommended', true)
            ->latest()
            ->take(4)
            ->get();

        // Jika belum ada yang ditandai rekomendasi, ambil produk terbaru
        if ($recommendedProducts->isEmpty()) {
            $recommendedProducts = $baseQuery()->latest()->take(4)->get();
        }

        // Produk Best Seller
        $bestSellerProducts = $baseQuery()
            ->where('is_best_seller', true)
            ->latest()
            ->take(4)
            ->get();

        // Kategori aktif untuk menu ringkas
        $categories = Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->get();

        $featuredMakers = Product::purchasable()
            ->with('umkm:id,name,region')
            ->latest()
            ->get()
            ->unique('umkm_id')
            ->take(6);

        return view('home', compact('recommendedProducts', 'bestSellerProducts', 'categories', 'featuredMakers'));
    }
}
