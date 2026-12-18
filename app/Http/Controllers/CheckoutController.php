<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Services\DeliveryLocationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Menampilkan halaman checkout.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $cart = Cart::with(['items.product.category', 'items.product.umkm:id,name,region,address'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        return view('checkout.index', [
            'cart' => $cart,
            'items' => $cart->items,
            'groups' => $cart->items->groupBy(fn ($item) => $item->product?->umkm_id ?? 'unavailable'),
            'user' => $request->user(),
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
            // C4: format nomor telepon Indonesia (08 / 62 / +62, 9–15 digit)
            'recipient_phone' => ['required', 'string', 'max:30', 'regex:/\A(?:08|\+?62)[0-9]{7,13}\z/'],
            'payment_method' => ['required', 'in:transfer,cod'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi untuk pengantaran.',
            'recipient_phone.regex' => 'Format nomor telepon tidak valid. Gunakan 08xx, 62xx, atau +62xx (9–15 digit).',
        ]);

        $user = $request->user();
        $cart = Cart::with(['items.product.umkm'])
            ->where('user_id', $user->id)
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            $recentOrders = Order::where('user_id', $user->id)
                ->where('created_at', '>=', now()->subSeconds(60))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            if ($recentOrders->count() === 1) {
                return redirect()->route('orders.show', $recentOrders->first())
                    ->with('success', 'Pesananmu sudah dibuat. Silakan lanjutkan pembayaran.');
            }

            if ($recentOrders->count() > 1) {
                return redirect()->route('orders.index')
                    ->with('success', 'Pesananmu sudah dibuat. Silakan lanjutkan pembayaran.');
            }

            return redirect()->route('cart.index')
                ->with('error', 'Keranjang belanja kosong.');
        }

        $maxAttempts = 5; // C3: retry tabrakan nomor pesanan
        $orders = collect();

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $orders = DB::transaction(function () use ($user, $cart, $request, $validated) {
                    $orders = collect();
                    $products = [];

                    // C1: kumpulkan id produk unik, urut naik agar tidak deadlock
                    $productIds = $cart->items
                        ->map(fn ($item) => $item->product_id)
                        ->unique()
                        ->sort()
                        ->values()
                        ->all();

                    // Kunci setiap produk (lockForUpdate), urut id naik
                    foreach ($productIds as $productId) {
                        $product = Product::purchasable()->with('umkm')->whereKey($productId)->lockForUpdate()->first();
                        $products[$productId] = $product;
                    }

                    // Cek is_active dan stok pada baris yang sudah dikunci
                    foreach ($cart->items as $item) {
                        $product = $products[$item->product_id];

                        if (! $product || ! $product->is_active) {
                            throw new \RuntimeException('Salah satu produk di keranjang sudah tidak tersedia.');
                        }

                        if (! $product->hasStock($item->quantity)) {
                            throw new \RuntimeException("Stok {$product->name} tidak mencukupi.");
                        }
                    }

                    $groups = $cart->items->groupBy(fn ($item) => $products[$item->product_id]->umkm_id);
                    $locations = app(DeliveryLocationService::class);
                    $zones = ShippingZone::where('is_active', true)->orderBy('min_distance')->get();

                    foreach ($groups as $umkmId => $items) {
                        $umkm = $products[$items->first()->product_id]->umkm;
                        $distance = null;
                        $zone = null;
                        $shippingCost = 0;
                        if ($request->delivery_method === Order::DELIVERY_METHOD_DELIVERY) {
                            try {
                                $distance = $locations->drivingDistanceKm(
                                    (float) $validated['delivery_latitude'],
                                    (float) $validated['delivery_longitude'],
                                    $locations->umkmCoordinates($umkm)
                                );
                            } catch (ValidationException $exception) {
                                throw new \RuntimeException('Pengiriman dari UMKM '.$umkm->name.': '.collect($exception->errors())->flatten()->first());
                            }
                            $zone = $zones->first(fn (ShippingZone $candidate) => $candidate->isApplicable($distance));
                            if (! $zone) {
                                throw new \RuntimeException("Lokasi tujuan di luar area layanan UMKM {$umkm->name} ({$distance} km). Pilih ambil sendiri atau periksa alamat tujuan.");
                            }
                            $shippingCost = $zone->shipping_cost;
                        }

                        $subtotal = 0;
                        foreach ($items as $item) {
                            $product = $products[$item->product_id];
                            if ($product->isStock()) {
                                $product->decrement('stock', $item->quantity);
                            }
                            $subtotal += $product->price * $item->quantity;
                        }

                        $isCod = $request->payment_method === Order::PAYMENT_METHOD_COD;
                        $initialStatus = $isCod ? Order::STATUS_AWAITING_CONFIRMATION : Order::STATUS_PENDING_PAYMENT;

                        $order = Order::create([
                            'user_id' => $user->id,
                            'umkm_id' => $umkmId,
                            'order_number' => 'TL-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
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
                                : 'Ambil di '.$umkm->name.' - '.$umkm->address,
                            'payment_method' => $validated['payment_method'],
                            'payment_deadline' => now()->addHours($isCod ? (int) config('topleslokal.cod_confirmation_hours', 24) : 24),
                            'status' => $initialStatus,
                            'notes' => $request->notes,
                            'confirmed_at' => null,
                        ]);

                        foreach ($items as $item) {
                            $product = $products[$item->product_id];
                            OrderItem::create([
                                'order_id' => $order->id,
                                'product_id' => $item->product_id,
                                'product_name' => $product->name,
                                'price' => $product->price,
                                'base_price' => $product->base_price,
                                'quantity' => $item->quantity,
                                'subtotal' => $product->price * $item->quantity,
                            ]);
                        }

                        Payment::create([
                            'order_id' => $order->id,
                            'payment_method' => $validated['payment_method'],
                            'amount' => $subtotal + $shippingCost,
                            'status' => $isCod ? Payment::STATUS_COD_PENDING : Payment::STATUS_PENDING,
                        ]);

                        OrderStatusHistory::create([
                            'order_id' => $order->id,
                            'status' => $initialStatus,
                            'note' => $isCod
                                ? 'Pesanan bayar di tempat dibuat, menunggu konfirmasi admin.'
                                : 'Pesanan dibuat, menunggu pembayaran dalam 24 jam.',
                            'changed_by' => $user->id,
                        ]);

                        $orders->push($order);
                    }

                    $cart->items()->delete();

                    return $orders;
                });

                break; // berhasil, keluar dari loop
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt === $maxAttempts) {
                    return redirect()->route('cart.index')->with('error', 'Terjadi kesalahan membuat nomor pesanan. Silakan coba lagi.');
                }
                continue;
            } catch (\RuntimeException $e) {
                return redirect()->route('cart.index')->with('error', $e->getMessage());
            }
        }

        DB::afterCommit(function () use ($orders) {
            try {
                $admins = \App\Models\User::where('role', \App\Models\User::ROLE_ADMIN)
                    ->whereNotNull('email')->where('email', '!=', '')->get();
                foreach ($orders as $order) {
                    foreach ($admins as $admin) {
                        try {
                            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\NewOrderAdminMail($order));
                        } catch (\Throwable $exception) {
                            report($exception);
                        }
                    }
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        });

        if ($orders->count() > 1) {
            return redirect()->route('orders.index')->with('success', 'Pesananmu dipisah menjadi '.$orders->count().' pesanan karena berasal dari UMKM berbeda. Bayar tiap pesanan secara terpisah.');
        }
        $order = $orders->first();

        return redirect()->route('orders.show', $order)
            ->with('success', "Pesanan #{$order->order_number} berhasil dibuat!");
    }
}
