<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ShippingZone;
use App\Services\DeliveryLocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman checkout.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $cart = Cart::with(['items.product.category'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $zones = ShippingZone::where('is_active', true)
            ->orderBy('min_distance')
            ->get();

        return view('checkout.index', [
            'cart'  => $cart,
            'items' => $cart->items,
            'zones' => $zones,
            'user'  => $request->user(),
        ]);
    }

    /**
     * Memproses checkout menjadi pesanan baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_method' => ['required', 'in:delivery,pickup'],
            'delivery_address' => ['required_if:delivery_method,delivery', 'nullable', 'string', 'max:500'],
            'delivery_latitude' => ['required_if:delivery_method,delivery', 'nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['required_if:delivery_method,delivery', 'nullable', 'numeric', 'between:-180,180'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'payment_method' => ['required', 'in:transfer,cod'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi untuk metode Delivery.',
        ]);

        $distance = null;
        $zone = null;
        $shippingCost = 0;
        $zoneId = null;
        if ($request->delivery_method === Order::DELIVERY_METHOD_DELIVERY) {
            try {
                $distance = app(DeliveryLocationService::class)->drivingDistanceKm(
                    (float) $request->delivery_latitude,
                    (float) $request->delivery_longitude
                );
            } catch (ValidationException $e) {
                return back()->withInput()->withErrors($e->errors());
            }
            $zone = ShippingZone::where('is_active', true)
                ->orderBy('min_distance')
                ->get()
                ->first(fn (ShippingZone $candidate) => $candidate->isApplicable($distance));
            if (! $zone) {
                return back()->withInput()->with('error', 'Lokasi berada di luar area layanan. Jarak yang terdeteksi: ' . $distance . ' km.');
            }
            $zoneId = $zone->id;
            $shippingCost = $zone->shipping_cost;
        }

        $user = $request->user();
        $cart = Cart::with(['items.product'])
            ->where('user_id', $user->id)
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja kosong.');
        }

        try {
            $order = DB::transaction(function () use ($user, $cart, $request, $zone, $distance, $shippingCost, $validated) {
                $subtotal = 0;

                foreach ($cart->items as $item) {
                    $product = $item->product;

                    if (! $product || ! $product->is_active) {
                        throw new \RuntimeException('Salah satu produk di keranjang sudah tidak tersedia.');
                    }

                    if (! $product->hasStock($item->quantity)) {
                        throw new \RuntimeException("Stok {$product->name} tidak mencukupi.");
                    }

                    if ($product->isStock()) {
                        $product->decrement('stock', $item->quantity);
                    }

                    $subtotal += $product->price * $item->quantity;
                }

                $isCod = $request->payment_method === Order::PAYMENT_METHOD_COD;
                $initialStatus = $isCod ? Order::STATUS_PROCESSING : Order::STATUS_PENDING_PAYMENT;

                $order = Order::create([
                    'user_id' => $user->id,
                    'order_number' => 'TL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)),
                    'subtotal' => $subtotal,
                    'delivery_method' => $request->delivery_method,
                    'shipping_zone_id' => $zone?->id,
                    'distance' => $distance,
                    'delivery_latitude' => $request->delivery_method === Order::DELIVERY_METHOD_DELIVERY ? $request->delivery_latitude : null,
                    'delivery_longitude' => $request->delivery_method === Order::DELIVERY_METHOD_DELIVERY ? $request->delivery_longitude : null,
                    'shipping_cost' => $shippingCost,
                    'recipient_name' => $request->recipient_name,
                    'recipient_phone' => $request->recipient_phone,
                    'delivery_address' => $request->delivery_method === Order::DELIVERY_METHOD_DELIVERY
                        ? $request->delivery_address
                        : 'Ambil di tempat (' . config('topleslokal.address') . ')',
                    'payment_method' => $validated['payment_method'],
                    'payment_deadline' => $isCod ? null : now()->addHours(24),
                    'status' => $initialStatus,
                    'notes' => $request->notes,
                    'confirmed_at' => $isCod ? now() : null,
                ]);

                foreach ($cart->items as $item) {
                    OrderItem::create([
                        'order_id'     => $order->id,
                        'product_id'   => $item->product_id,
                        'product_name' => $item->product->name,
                        'price'        => $item->product->price,
                        'quantity'     => $item->quantity,
                        'subtotal'     => $item->product->price * $item->quantity,
                    ]);
                }

                Payment::create([
                    'order_id'       => $order->id,
                    'payment_method' => $validated['payment_method'],
                    'amount'         => $subtotal + $shippingCost,
                    'status'         => $isCod ? Payment::STATUS_COD_PENDING : Payment::STATUS_PENDING,
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => $initialStatus,
                    'note'       => $isCod
                        ? 'Pesanan COD dibuat dan langsung diproses.'
                        : 'Pesanan dibuat, menunggu pembayaran dalam 24 jam.',
                    'changed_by' => $user->id,
                ]);

                $cart->items()->delete();

                return $order;
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan #{$order->order_number} berhasil dibuat!");
    }
}
