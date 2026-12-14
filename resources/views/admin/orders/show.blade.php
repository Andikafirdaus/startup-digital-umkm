<x-admin-layout>
    <x-slot name="header">Pesanan #{{ $order->order_number }}</x-slot>

    <div class="flex items-center justify-between mb-5 pb-4 border-b border-cream-200">
        <div>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-terracotta hover:underline">← Daftar Pesanan</a>
            <h2 class="font-serif font-bold text-xl text-brown-900 mt-1">#{{ $order->order_number }}
                <span class="ml-2 text-xs font-sans font-normal px-2 py-0.5 rounded-full border {{ \App\Services\OrderService::statusBadgeClass($order->status) }}">
                    {{ \App\Services\OrderService::statusLabel($order->status) }}
                </span>
            </h2>
        </div>
        <div class="text-right">
            <div class="text-xs text-brown-400">Total Bayar</div>
            <div class="font-serif font-bold text-xl text-terracotta">Rp{{ number_format($order->getTotal(), 0, ',', '.') }}</div>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-5 p-4 rounded-2xl bg-sage-50 border border-sage-200 text-sage-800 text-xs font-medium">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium">{{ session('error') }}</div>
    @endif

    @if ($order->umkm)
        <section class="mb-5 p-5 bg-white rounded-2xl border border-cream-200 text-xs space-y-2">
            <h3 class="font-semibold text-base">UMKM: {{ $order->umkm->name }}</h3>
            <p>Nomor WhatsApp: {{ $order->umkm->whatsapp }}</p>
            <p>Alamat UMKM: {{ $order->umkm->address }}</p>
        </section>
    @endif
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Data Pembeli & Pengiriman --}}
        <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
            <h3 class="font-serif font-bold text-base text-brown-900 mb-3 pb-2 border-b border-cream-100">Pembeli &amp; Pengiriman</h3>
            <dl class="space-y-2.5 text-xs">
                <div class="flex justify-between gap-3">
                    <dt class="text-brown-500">Nama</dt>
                    <dd class="font-semibold text-brown-900 text-right">{{ $order->user?->name ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-brown-500">No. HP / WA</dt>
                    <dd class="text-right">
                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', $order->user?->phone ?? '') }}" target="_blank" class="text-terracotta font-semibold hover:underline">
                            {{ $order->user?->phone ?? '-' }}
                        </a>
                    </dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-brown-500">Penerima</dt>
                    <dd class="text-brown-800 text-right">{{ $order->recipient_name }} ({{ $order->recipient_phone }})</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-brown-500">Metode</dt>
                    <dd class="font-semibold text-brown-900 text-right">{{ $order->isDelivery() ? 'Delivery' : 'Pickup' }}</dd>
                </div>
                @if ($order->isDelivery() && $order->shippingZone)
                    <div class="flex justify-between gap-3">
                        <dt class="text-brown-500">Zona Ongkir</dt>
                        <dd class="text-brown-800 text-right">{{ $order->shippingZone->name }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-3">
                    <dt class="text-brown-500">Alamat</dt>
                    <dd class="text-brown-800 text-right max-w-[220px]">{{ $order->delivery_address }}</dd>
                </div>
                @if ($order->notes)
                    <div class="flex justify-between gap-3">
                        <dt class="text-brown-500">Catatan</dt>
                        <dd class="text-brown-800 text-right max-w-[220px]">{{ $order->notes }}</dd>
                    </div>
                @endif
            </dl>

            @php
                $buyerWaNumber = \App\Models\StoreSetting::normalizePhoneForWhatsapp($order->recipient_phone)
                    ?? \App\Models\StoreSetting::normalizePhoneForWhatsapp($order->user?->phone);
            @endphp
            @if ($buyerWaNumber)
                <div class="mt-4">
                    <a href="https://wa.me/{{ $buyerWaNumber }}?text={{ urlencode('Halo ' . ($order->recipient_name ?: 'kak') . ', ini admin Toples Lokal mau tanya soal pesanan ' . $order->order_number . '.') }}" target="_blank" rel="noopener noreferrer"
                       class="block text-center w-full py-2.5 px-4 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark transition-colors">
                        Hubungi pembeli lewat WhatsApp
                    </a>
                </div>
            @endif

            <h3 class="font-serif font-bold text-base text-brown-900 mt-5 mb-3 pt-4 border-t border-cream-100">Rincian Kudapan</h3>
            <div class="space-y-2.5">
                @foreach ($order->items as $item)
                    <div class="flex justify-between items-center text-xs">
                        <div>
                            <span class="font-semibold text-brown-900">{{ $item->product_name }}</span>
                            <span class="text-brown-400 ml-1.5">{{ $item->quantity }} &times;</span>
                            <p class="mt-1 text-brown-600">Harga UMKM: Rp{{ number_format($item->base_price, 0, ',', '.') }} / buah | Bagian UMKM: Rp{{ number_format($item->base_price * $item->quantity, 0, ',', '.') }}</p>
                        </div>
                        <span class="font-semibold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 font-semibold text-xs">Total bagian UMKM: Rp{{ number_format($order->items->sum(fn ($item) => $item->base_price * $item->quantity), 0, ',', '.') }}</p>
            <div class="mt-4 pt-3 border-t border-cream-100 flex justify-between text-xs">
                <span class="text-brown-500">Subtotal + Ongkir ({{ $order->isDelivery() ? 'Rp'.number_format($order->shipping_cost, 0, ',', '.') : 'Gratis' }})</span>
                <span class="font-serif font-bold text-sm text-terracotta">Rp{{ number_format($order->getTotal(), 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Pembayaran & Aksi --}}
        <div class="space-y-6">
            @include('admin.orders.umkm-actions')
            <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                <h3 class="font-serif font-bold text-base text-brown-900 mb-3">Pembayaran ({{ $order->isCod() ? 'COD' : 'Transfer / QRIS' }})</h3>

                @if ($order->isCod())
                    <p class="text-xs text-brown-600">Siapkan uang tunai Rp{{ number_format($order->getTotal(), 0, ',', '.') }} saat pesanan diantar/diambil.</p>
                    @if ($order->status === \App\Models\Order::STATUS_COMPLETED)
                        <p class="mt-3 text-xs font-medium text-sage-800 bg-sage-50 border border-sage-200 rounded-xl p-2.5">COD diterima &amp; pesanan selesai.</p>
                    @endif
                @else
                    <p class="text-xs text-brown-600 mb-2">Status pembayaran: {{ $order->payment ? \App\Models\Payment::statusLabel($order->payment->status) : 'Belum ada data pembayaran' }}</p>
                    <p class="text-xs text-brown-600 mb-3">Nominal pembayaran: Rp{{ number_format($order->payment?->amount ?? $order->getTotal(), 0, ',', '.') }}</p>
                    @if ($order->payment?->proof_file)
                        <div class="p-3 rounded-xl bg-cream-50 border border-cream-200 mb-3 text-xs">
                            <p class="font-semibold text-brown-800">Bukti Pembayaran Terunggah</p>
                            <a href="{{ route('admin.orders.proof', $order) }}" target="_blank"
                               class="inline-block mt-1 text-terracotta font-semibold hover:underline">
                                Buka file bukti ({{ $order->payment->proof_original_name }})
                            </a>
                        </div>
                    @endif

                    @if ($order->payment?->rejection_reason)
                        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs mb-3">
                            <strong>Alasan Ditolak:</strong> {{ $order->payment->rejection_reason }}
                        </div>
                    @endif

                    @if ($order->payment?->isVerified())
                        <p class="text-xs text-sage-800 bg-sage-50 border border-sage-200 rounded-xl p-3 font-medium">
                            Pembayaran sudah diverifikasi oleh
                            <strong>{{ $order->payment->verifier?->name ?? 'Admin' }}</strong>
                            pada {{ $order->payment->verified_at?->format('d M Y, H:i') }}.
                        </p>
                    @endif
                @endif
            </div>

            @if ($order->status === \App\Models\Order::STATUS_AWAITING_CONFIRMATION)
                <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-4">
                    <h3 class="font-serif font-bold text-base text-brown-900">Konfirmasi pesanan bayar di tempat</h3>
                    <p class="text-xs text-brown-600">Batas konfirmasi: {{ $order->payment_deadline?->format('d M Y, H:i') }}</p>
                    <form method="POST" action="{{ route('admin.orders.cod-confirmation', $order) }}">
                        @csrf
                        <button name="decision" value="confirm" class="w-full py-2.5 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark">Konfirmasi pesanan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.orders.cod-confirmation', $order) }}" class="space-y-3">
                        @csrf
                        <label for="cod-reason" class="block text-xs font-semibold text-brown-700">Alasan penolakan (wajib, 5–300 karakter)</label>
                        <textarea id="cod-reason" name="cancellation_reason" required minlength="5" maxlength="300" class="w-full px-3 py-2 rounded-xl border-cream-300 text-xs">{{ old('cancellation_reason') }}</textarea>
                        @error('cancellation_reason') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                        <button name="decision" value="reject" class="w-full py-2.5 rounded-xl text-xs font-semibold border border-red-200 text-red-600 hover:bg-red-50">Tolak pesanan</button>
                    </form>
                </div>
            @endif

            {{-- Form Aksi Admin --}}
            @if ($order->status === \App\Models\Order::STATUS_PAYMENT_REVIEW || $order->status === \App\Models\Order::STATUS_PAYMENT_REJECTED)
                <form method="POST" action="{{ route('admin.orders.payment', $order) }}" class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    @csrf
                    <h3 class="font-serif font-bold text-base text-brown-900 mb-4">Keputusan Verifikasi</h3>
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <input type="hidden" name="decision" value="verify" id="decision-verify">
                        <input type="hidden" name="decision" value="reject" id="decision-reject">
                    </div>
                    <label class="block text-xs font-semibold text-brown-700 mb-1.5">Alasan Penolakan (wajib jika menyetujui "Tolak")</label>
                    <input type="text" name="rejection_reason" maxlength="300" placeholder="Contoh: Nominal tidak sesuai / rekening tidak terdaftar"
                           class="w-full px-3.5 py-2.5 rounded-xl border-cream-300 text-xs focus:border-terracotta mb-4">
                    <div class="flex gap-3">
                        <button type="submit" name="decision" value="verify"
                                class="flex-1 py-2.5 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark transition-colors">
                            ✓ Setujui / Verifikasi
                        </button>
                        <button type="submit" name="decision" value="reject"
                                class="flex-1 py-2.5 rounded-xl text-xs font-semibold bg-red-500 text-white hover:bg-red-600 transition-colors">
                            ✕ Tolak Pembayaran
                        </button>
                    </div>
                </form>
            @endif

            @if (in_array($order->status, [
                \App\Models\Order::STATUS_CONFIRMED,
                \App\Models\Order::STATUS_PROCESSING,
                \App\Models\Order::STATUS_READY_FOR_PICKUP,
                \App\Models\Order::STATUS_READY_FOR_DELIVERY,
            ]))
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    @csrf
                    <h3 class="font-serif font-bold text-base text-brown-900 mb-4">Perbarui Status</h3>
                    <div class="grid grid-cols-1 gap-2.5">
                        @if (in_array($order->status, [\App\Models\Order::STATUS_CONFIRMED]))
                            <button type="submit" name="new_status" value="processing"
                                    class="w-full py-2.5 px-3 rounded-xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors text-left flex items-center justify-between">
                                <span>Mulai Proses Kudapan</span>
                                <span class="text-brown-300">→</span>
                            </button>
                        @endif
                        @if ($order->status === \App\Models\Order::STATUS_PROCESSING)
                            <button type="submit" name="new_status" value="ready_for_delivery"
                                    class="w-full py-2.5 px-3 rounded-xl text-xs font-semibold bg-indigo-500 text-white hover:bg-indigo-600 transition-colors text-left flex items-center justify-between">
                                <span>{{ $order->isPickup() ? 'Tandai Siap Diambil' : 'Tandai Siap Dikirim / Dikirim' }}</span>
                                <span class="text-indigo-200">→</span>
                            </button>
                        @endif
                        @if (in_array($order->status, [\App\Models\Order::STATUS_READY_FOR_PICKUP, \App\Models\Order::STATUS_READY_FOR_DELIVERY, \App\Models\Order::STATUS_PROCESSING]))
                            <button type="submit" name="new_status" value="completed"
                                    class="w-full py-2.5 px-3 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark transition-colors text-left flex items-center justify-between">
                                <span>Tandai Selesai (Pesanan Diterima / COD Diterima)</span>
                                <span class="text-sage-200">✓</span>
                            </button>
                        @endif
                    </div>
                </form>
            @endif

            @if ($order->status === \App\Models\Order::STATUS_CANCELLATION_REQUESTED)
                <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-4">
                    <div>
                        <h3 class="font-serif font-bold text-base text-brown-900 mb-3">Pengajuan Batal Pembeli</h3>
                        <p class="text-xs text-brown-500 mb-1">Alasan: {{ $order->cancellation_reason }}</p>
                        <p class="text-xs text-brown-400">Status sebelumnya: {{ \App\Services\OrderService::statusLabel($order->status_before_cancellation) }}</p>
                    </div>

                    <form method="POST" action="{{ route('admin.orders.cancellation', $order) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <div>
                            <label class="block text-xs font-semibold text-brown-700 mb-1">Catatan Admin (opsional)</label>
                            <input type="text" name="admin_note" maxlength="300" placeholder="Contoh: Pembatalan disetujui karena ..."
                                   class="w-full px-3 py-2 rounded-xl border-cream-300 text-xs focus:border-terracotta">
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark transition-colors">
                            Setujui Pembatalan
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.orders.cancellation', $order) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <div>
                            <label class="block text-xs font-semibold text-brown-700 mb-1">Catatan Admin (opsional)</label>
                            <input type="text" name="admin_note" maxlength="300" placeholder="Contoh: Pesanan sudah diproses, tidak bisa dibatalkan"
                                   class="w-full px-3 py-2 rounded-xl border-cream-300 text-xs focus:border-terracotta">
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 rounded-xl text-xs font-semibold border border-brown-300 text-brown-700 hover:bg-cream-50 transition-colors">
                            Tolak &amp; Lanjutkan Proses
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- Riwayat Status --}}
    <div class="mt-6 bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
        <h3 class="font-serif font-bold text-base text-brown-900 mb-4">Riwayat Perubahan Status</h3>
        <div class="space-y-3">
            @foreach ($order->statusHistories()->latest()->get() as $history)
                <div class="flex items-start gap-3 text-xs">
                    <span class="w-2 h-2 rounded-full bg-terracotta mt-1.5 shrink-0"></span>
                    <div class="flex-grow">
                        <div class="flex flex-wrap justify-between items-start gap-2">
                            <span class="font-semibold text-brown-900">{{ \App\Services\OrderService::statusLabel($history->status) }}</span>
                            <span class="text-brown-400">{{ $history->created_at->format('d M Y, H:i') }}</span>
                        </div>
                        @if ($history->note)
                            <p class="text-brown-500 mt-0.5">{{ $history->note }}</p>
                        @endif
                        @if ($history->changedBy)
                            <p class="text-brown-400 text-[11px] mt-0.5">oleh {{ $history->changedBy->name }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-admin-layout>
