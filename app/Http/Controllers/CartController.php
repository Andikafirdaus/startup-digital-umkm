<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Menampilkan halaman keranjang belanja milik pengguna yang login.
     */
    public function index(Request $request): View
    {
        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
        $cart->load(['items.product.category']);

        return view('cart.index', [
            'cart'  => $cart,
            'items' => $cart->items,
        ]);
    }

    /**
     * Menambahkan produk ke keranjang belanja.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity'   => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $quantity = (int) ($validated['quantity'] ?? 1);

        $product = Product::with('category')
            ->where('id', $validated['product_id'])
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->first();

        if (! $product) {
            return back()->with('error', 'Produk tidak tersedia atau sedang nonaktif.');
        }

        $cart = Cart::firstOrCreate(['user_id' => $request->user()->id]);
        $existingItem = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->first();

        $newQuantity = $existingItem ? $existingItem->quantity + $quantity : $quantity;

        if (! $product->hasStock($newQuantity)) {
            $sisa = max(0, (int) $product->stock);
            return back()->with('error', "Stok tidak mencukupi. Sisa stok tersedia: {$sisa} unit.");
        }

        if ($existingItem) {
            $existingItem->update([
                'quantity' => $newQuantity,
                'price'    => $product->price,
            ]);
        } else {
            CartItem::create([
                'cart_id'    => $cart->id,
                'product_id' => $product->id,
                'quantity'   => $newQuantity,
                'price'      => $product->price,
            ]);
        }

        return back()->with('success', "{$product->name} berhasil ditambahkan ke keranjang.");
    }

    /**
     * Memperbarui jumlah item di keranjang.
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        if ($cartItem->cart->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke item keranjang ini.');
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $quantity = (int) $validated['quantity'];
        $product  = $cartItem->product;

        if (! $product || ! $product->is_active) {
            return back()->with('error', 'Produk sudah tidak tersedia.');
        }

        if (! $product->hasStock($quantity)) {
            $sisa = max(0, (int) $product->stock);
            return back()->with('error', "Stok {$product->name} hanya tersisa {$sisa} unit.");
        }

        $cartItem->update([
            'quantity' => $quantity,
            'price'    => $product->price,
        ]);

        return back()->with('success', 'Jumlah item keranjang diperbarui.');
    }

    /**
     * Menghapus item dari keranjang.
     */
    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        if ($cartItem->cart->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke item keranjang ini.');
        }

        $cartItem->delete();

        return back()->with('success', 'Item dihapus dari keranjang.');
    }
}
