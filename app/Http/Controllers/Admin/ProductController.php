<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductStoreRequest;
use App\Http\Requests\Admin\ProductUpdateRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'umkm']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('sales_type')) {
            $query->where('sales_type', $request->sales_type);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $products = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', ['categories' => $categories, 'umkms' => \App\Models\Umkm::active()->orderBy('name')->get(), 'markupPercent' => \App\Models\StoreSetting::markupPercent()]);
    }

    public function store(ProductStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['price'] = Product::sellingPrice((int) $data['base_price'], \App\Models\StoreSetting::markupPercent());

        // Buat slug otomatis dan jamin unik
        $data['slug'] = $this->generateUniqueSlug($request->name);

        // Upload foto dengan nama file acak
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // Preorder tidak menggunakan stok
        if ($data['sales_type'] === Product::SALES_TYPE_PREORDER) {
            $data['stock'] = null;
        }

        $data['is_best_seller'] = $request->boolean('is_best_seller');
        $data['is_recommended'] = $request->boolean('is_recommended');
        $data['is_active']      = $request->boolean('is_active', true);

        Product::create($data);

        return redirect()->route('admin.products.index')
                         ->with('success', 'Produk "' . $data['name'] . '" berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', ['product' => $product, 'categories' => $categories, 'umkms' => \App\Models\Umkm::active()->orderBy('name')->get(), 'markupPercent' => \App\Models\StoreSetting::markupPercent()]);
    }

    public function update(ProductUpdateRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $data['price'] = Product::sellingPrice((int) $data['base_price'], \App\Models\StoreSetting::markupPercent());

        // Slug tidak diubah otomatis saat nama diedit untuk menjaga stabilitas URL.
        // Jika slug kosong (safety fallback), buat baru yang unik.
        if (empty($product->slug)) {
            $data['slug'] = $this->generateUniqueSlug($request->name, $product->id);
        }

        // Upload foto baru: hapus foto lama jika ada
        if ($request->hasFile('image')) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        // Preorder tidak menggunakan stok
        if ($data['sales_type'] === Product::SALES_TYPE_PREORDER) {
            $data['stock'] = null;
        }

        $data['is_best_seller'] = $request->boolean('is_best_seller');
        $data['is_recommended'] = $request->boolean('is_recommended');
        $data['is_active']      = $request->boolean('is_active');

        $product->update($data);

        return redirect()->route('admin.products.index')
                         ->with('success', 'Produk "' . $product->name . '" berhasil diperbarui.');
    }

    /**
     * Mengubah status aktif/nonaktif produk (bukan hapus permanen).
     */
    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        $statusText = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Produk \"{$product->name}\" berhasil {$statusText}.");
    }

    /**
     * Generate slug unik dari nama produk.
     */
    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug     = $baseSlug;
        $counter  = 1;

        while (
            Product::where('slug', $slug)
                   ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                   ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
