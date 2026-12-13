<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductCatalogController extends Controller
{
    /**
     * Katalog produk publik dengan filter dan pencarian.
     * Hanya menampilkan produk aktif dari kategori aktif.
     */
    public function index(Request $request): View
    {
        $query = Product::purchasable()->with(['category', 'umkm:id,name,region']);

        // Pencarian nama produk atau nama UMKM pembuat
        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhereHas('umkm', fn ($umkm) => $umkm->where('name', 'like', $term));
            });
        }

        // Filter berdasarkan kategori
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // Filter berdasarkan jenis penjualan (stock / preorder)
        if ($request->filled('sales_type')) {
            $query->where('sales_type', $request->sales_type);
        }

        $products = $query->latest()->paginate(9)->withQueryString();

        $categories = Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Detail produk berdasarkan slug.
     * Mengembalikan 404 jika produk nonaktif atau kategori produk nonaktif.
     */
    public function show(string $slug): View
    {
        $product = Product::where('slug', $slug)
            ->purchasable()
            ->with(['category', 'umkm:id,name,region'])
            ->firstOrFail();

        // Produk lainnya dari kategori yang sama (maksimal 4, hanya aktif, kecuali produk ini)
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->purchasable()
            ->with(['category', 'umkm:id,name,region'])
            ->latest()
            ->take(4)
            ->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}
