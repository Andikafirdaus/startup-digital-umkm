<x-public-layout>
    <x-slot name="title">Pesanan #{{ $order->order_number }}</x-slot>

    <div class="bg-cream-50 border-b border-cream-200 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('orders.index') }}" class="text-sm font-bold text-terracotta-dark hover:underline">Kembali ke riwayat pesanan</a>
                <h1 class="font-serif font-bold text-3xl sm:text-4xl text-brown-900 mt-2">Pesanan #{{ $order->order_number }}</h1>
                @if ($order->umkm)<p class="mt-2 text-sm font-bold text-sage-700">Dari {{ $order->umkm->name }} - {{ $order->umkm->region }}</p>@endif
                <p class="text-xs text-brown-500 mt-1">Dibuat pada {{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>
            <span class="px-4 py-1.5 rounded-full text-sm font-bold border {{ \App\Services\OrderService::statusBadgeClass($order->status) }}">
                {{ \App\Services\OrderService::statusLabel($order->status) }}
            </span>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <x-order-stepper :status="$order->status" />
        @if (session('success'))
            <div class="p-4 rounded-2xl bg-sage-50 border border-sage-200 text-sage-800 text-xs sm:text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-medium">{{ session('error') }}</div>
        @endif

        @if ($order->wasCancelledByAdmin())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
                <p>Pesanan dibatalkan oleh admin: {{ $order->cancellation_reason }}</p>
                @if ($order->isTransfer() && $order->payment?->isVerified())
                    <p>Dana akan dikembalikan penuh termasuk ongkir. Ajukan pengembalian dana di bawah.</p>
                @elseif ($order->isCod())
                    <p>Tidak ada pembayaran yang perlu dikembalikan.</p>
                @endif
            </div>
        @endif
        <div class="grid grid-cols-1 lg:grid-cols-[1.6fr_1fr] gap-6 items-start">
            {{-- Kolom Kiri --}}
            <div class="space-y-6">
                {{-- Item Pesanan --}}
                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4 pb-3 border-b border-cream-100">Rincian Kudapan</h2>
                    <div class="space-y-3">
                        @foreach ($order->items as $item)
                            <div class="flex justify-between items-center text-sm gap-4">
                                <div>
                                    <div class="font-semibold text-brown-900">{{ $item->product_name }}</div>
                                    <div class="text-xs text-brown-500">{{ $item->quantity }} &times; Rp{{ number_format($item->price, 0, ',', '.') }}</div>
                                </div>
                                <div class="font-serif font-bold text-brown-900">
                                    Rp{{ number_format($item->subtotal, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-5 pt-4 border-t border-cream-100 space-y-1.5 text-sm">
                        <div class="flex justify-between text-brown-600">
                            <span>Subtotal</span>
                            <span>Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-brown-600">
                            <span>Ongkir ({{ $order->isDelivery() ? ($order->shippingZone?->name ?? 'Delivery') : 'Pickup' }})</span>
                            <span>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between font-serif font-bold text-3xl text-terracotta-dark pt-2">
                            <span>Total</span>
                            <span>Rp{{ number_format($order->getTotal(), 0, ',', '.') }}</span>
                        </div>
                    </div>
                </section>

                {{-- Info Pengiriman --}}
                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm text-sm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-3">Info Pengambilan &amp; Penerima</h2>
                    <dl class="space-y-2 text-xs sm:text-sm">
                        <div class="flex justify-between gap-4"><dt class="text-brown-500">Penerima</dt><dd class="font-semibold text-brown-900 text-right">{{ $order->recipient_name }} ({{ $order->recipient_phone }})</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-brown-500">Metode</dt><dd class="font-semibold text-brown-900 text-right">{{ $order->isDelivery() ? 'Delivery' : 'Pickup' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-brown-500">Alamat</dt><dd class="text-brown-800 text-right max-w-xs">{{ $order->delivery_address }}</dd></div>
                        @if ($order->notes)
                            <div class="flex justify-between gap-4"><dt class="text-brown-500">Catatan</dt><dd class="text-brown-800 text-right max-w-xs">{{ $order->notes }}</dd></div>
                        @endif
                    </dl>
                </section>

                @if (
                    $order->isPickup()
                    && $order->umkm
                    && filled($order->umkm->latitude)
                    && filled($order->umkm->longitude)
                    && in_array($order->status, [
                        \App\Models\Order::STATUS_CONFIRMED,
                        \App\Models\Order::STATUS_PROCESSING,
                        \App\Models\Order::STATUS_READY_FOR_PICKUP,
                    ], true)
                )
                    <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm text-sm">
                        <h2 class="font-serif font-bold text-lg text-brown-900 mb-3">Lokasi pengambilan</h2>
                        <p class="font-semibold text-brown-900">{{ $order->umkm->name }}</p>
                        <p class="text-brown-700 mt-1">{{ $order->umkm->address }}</p>
                        <p class="text-xs text-brown-500 mt-3 mb-4">Ambil pesanan Anda di alamat ini. Tunjukkan nomor pesanan kepada penjual.</p>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $order->umkm->latitude }},{{ $order->umkm->longitude }}"
                           target="_blank" rel="noopener noreferrer"
                           class="block w-full text-center py-3 px-4 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">
                            Buka di Google Maps
                        </a>
                    </section>
                @endif

                @include('orders.partials.refunds')

                {{-- Riwayat Status --}}
                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">Riwayat Status</h2>
                    <div class="space-y-3">
                        @foreach ($order->statusHistories()->latest()->get() as $history)
                            <div class="flex items-start gap-3 text-xs">
                                <span class="w-2 h-2 rounded-full bg-terracotta mt-1.5 shrink-0"></span>
                                <div>
                                    <div class="font-semibold text-brown-900">
                                        {{ \App\Services\OrderService::statusLabel($history->status) }}
                                        <span class="font-normal text-brown-400 ml-1">{{ $history->created_at->format('d M Y, H:i') }}</span>
                                    </div>
                                    @if ($history->note)
                                        <p class="text-brown-500">{{ $history->note }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Kolom Kanan: Pembayaran & Aksi --}}
            <div class="space-y-6">
                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-3">Pembayaran</h2>
                    <p class="text-xs text-brown-600 mb-3">
                        Metode: <strong class="text-brown-900">{{ $order->isCod() ? 'COD (Bayar di Tempat)' : 'Transfer Bank / QRIS' }}</strong>
                    </p>

                    @if ($order->isTransfer())
                        @if (in_array($order->status, [\App\Models\Order::STATUS_PENDING_PAYMENT, \App\Models\Order::STATUS_PAYMENT_REJECTED]))
                            <h2 class="font-serif font-bold text-2xl text-terracotta-dark mb-4">Bayar sekarang</h2>
                            <p class="font-serif font-bold text-3xl text-terracotta-dark mb-4">Rp{{ number_format($order->getTotal(), 0, ',', '.') }}</p>
                            <div class="mb-4"><x-admin-payment-details :amount="$order->getTotal()" /></div>
                        @endif
                        @if ($order->payment_deadline && in_array($order->status, [\App\Models\Order::STATUS_PENDING_PAYMENT, \App\Models\Order::STATUS_PAYMENT_REJECTED]))
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs mb-4">
                                Batas bayar: <strong>{{ $order->payment_deadline->format('d M Y, H:i') }}</strong>
                            </div>
                        @endif

                        @if ($order->payment?->rejection_reason)
                            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs mb-4">
                                <strong>Alasan Ditolak:</strong> {{ $order->payment->rejection_reason }}
                            </div>
                        @endif

                        @if ($order->payment?->proof_file)
                            <div class="mb-4">
                                <p class="text-xs font-semibold text-brown-700 mb-1.5">Bukti Terunggah:</p>
                                <x-proof-preview :src="route('orders.proof', $order)" :name="$order->payment->proof_original_name" :is-image="str_starts_with($order->payment->proof_mime_type ?? '', 'image/')" />
                            </div>
                        @endif

                        @if (in_array($order->status, [\App\Models\Order::STATUS_PENDING_PAYMENT, \App\Models\Order::STATUS_PAYMENT_REJECTED]))
                            <form method="POST" action="{{ route('orders.upload-proof', $order) }}" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="proof_file" class="block text-xs font-semibold text-brown-700 mb-1">
                                        {{ $order->status === \App\Models\Order::STATUS_PAYMENT_REJECTED ? 'Upload Ulang Bukti Bayar' : 'Upload Bukti Transfer / QRIS' }}
                                    </label>
                                    <input id="proof_file" type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                                           class="w-full text-xs text-brown-700 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-cream-100 file:text-brown-800 hover:file:bg-cream-200">
                                    @error('proof_file') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                                </div>
                                <button type="submit"
                                        class="w-full py-3 px-4 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">
                                    Kirim Bukti Pembayaran
                                </button>
                            </form>
                        @endif
                    @else
                        @if ($order->status === \App\Models\Order::STATUS_AWAITING_CONFIRMATION)
                            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 p-3 rounded-xl mb-3">Pesanan Anda menunggu konfirmasi admin. Batas konfirmasi: {{ $order->payment_deadline?->format('d M Y, H:i') }}. Jika belum dikonfirmasi sampai batas waktu, pesanan dibatalkan otomatis.</p>
                        @endif
                        <p class="text-xs text-sage-700 bg-sage-50 border border-sage-200 p-3 rounded-xl">
                            Siapkan uang tunai sebesar <strong>Rp{{ number_format($order->getTotal(), 0, ',', '.') }}</strong> saat pesanan tiba / diambil.
                        </p>
                    @endif
                </section>

                @if (in_array($order->status, [\App\Models\Order::STATUS_READY_FOR_PICKUP, \App\Models\Order::STATUS_READY_FOR_DELIVERY]))
                    <form method="POST" action="{{ route('orders.received', $order) }}" onsubmit="return confirm('Pesanan sudah diterima dengan baik?');">
                        @csrf
                        <button class="w-full py-3 px-4 rounded-2xl bg-sage text-white text-xs font-semibold">Pesanan sudah saya terima</button>
                    </form>
                @endif
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo admin Toples Lokal, saya mau tanya pesanan ' . $order->order_number) }}" target="_blank" rel="noopener noreferrer"
                   class="block text-center w-full py-4 px-4 rounded-2xl text-base font-bold bg-sage-100 text-sage-800 hover:bg-sage-200 transition-colors">
                    Tanya admin lewat WhatsApp
                </a>

                @if (in_array($order->status, [\App\Models\Order::STATUS_AWAITING_CONFIRMATION, \App\Models\Order::STATUS_PENDING_PAYMENT, \App\Models\Order::STATUS_PAYMENT_REJECTED, \App\Models\Order::STATUS_PAYMENT_REVIEW]))
                    <section class="rounded-3xl bg-white border border-cream-200 p-6">
                        <h2 class="font-serif font-bold text-2xl text-brown-900 mb-2">Perlu membatalkan?</h2>
                        <p class="text-sm text-brown-600 mb-4">Hubungi admin bila ada kendala, atau batalkan pesanan Anda di sini.</p>
                        <form method="POST" action="{{ route('orders.cancel', $order) }}"
                              onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
                            @csrf
                            <button type="submit"
                                    class="w-full py-3 px-4 rounded-2xl text-sm font-bold border-2 border-red-200 text-red-700 hover:bg-red-50 transition-colors">
                                Batalkan Pesanan
                            </button>
                        </form>
                    </section>
                @endif

                @if (in_array($order->status, [\App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_PROCESSING, \App\Models\Order::STATUS_READY_FOR_PICKUP, \App\Models\Order::STATUS_READY_FOR_DELIVERY]))
                    <form method="POST" action="{{ route('orders.request-cancellation', $order) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="cancellation_reason" class="block text-xs font-semibold text-brown-700 mb-1">
                                Alasan Pembatalan (wajib, min 5 karakter)
                            </label>
                            <textarea id="cancellation_reason" name="cancellation_reason" rows="3" maxlength="300"
                                      class="w-full rounded-2xl border-2 border-cream-300 px-3 py-3 text-sm focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20"
                                      placeholder="Tulis alasan pembatalan Anda...">{{ old('cancellation_reason') }}</textarea>
                            @error('cancellation_reason') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit"
                                class="w-full py-3 px-4 rounded-2xl text-xs font-semibold border border-red-200 text-red-600 hover:bg-red-50 transition-colors">
                            Ajukan Pembatalan
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-public-layout>
