@if ($order->canForwardToUmkm())
    <section class="bg-white rounded-[22px] p-5 sm:p-6 border border-cream-200 shadow-warm space-y-3">
        <h3 class="font-serif font-bold text-lg text-brown-900">Teruskan ke UMKM</h3>
        <p class="text-xs text-brown-500">
            @if ($order->umkm?->email && filter_var($order->umkm->email, FILTER_VALIDATE_EMAIL))
                Email otomatis terkirim ke {{ $order->umkm->email }}
            @else
                UMKM belum punya email: teruskan lewat WhatsApp.
            @endif
        </p>
        @php
            $umkmNumber = \App\Models\StoreSetting::normalizePhoneForWhatsapp($order->umkm?->whatsapp);
            $umkmMessage = \App\Support\UmkmOrderMessage::make($order);
        @endphp
        @if ($umkmNumber)
            <a href="https://wa.me/{{ $umkmNumber }}?text={{ urlencode($umkmMessage) }}" target="_blank" rel="noopener noreferrer" class="block text-center py-3 rounded-xl bg-terracotta-dark text-white text-xs font-semibold hover:bg-terracotta-700 transition-colors">Kirim lewat WhatsApp</a>
        @else
            <p class="p-3 rounded-xl bg-amber-50 text-amber-800 text-xs">Nomor WhatsApp UMKM belum valid atau UMKM belum tercatat. Periksa data UMKM dahulu.</p>
        @endif
        <p class="text-xs text-brown-500">Periksa pesan, kirim lewat WhatsApp, lalu tandai sudah diteruskan.</p>
        <pre class="whitespace-pre-wrap break-words text-xs bg-cream-50 rounded-xl p-3 font-sans">{{ $umkmMessage }}</pre>
        @if ($order->forwarded_at)
            <p class="text-xs font-semibold text-sage-800">Sudah diteruskan {{ $order->forwarded_at->format('d M Y, H:i') }}</p>
        @elseif ($order->umkm)
            <form method="POST" action="{{ route('admin.orders.forwarded', $order) }}">
                @csrf
                <button class="px-4 py-2 rounded-xl bg-terracotta-dark text-white text-xs font-semibold hover:bg-terracotta-700 transition-colors">Tandai sudah diteruskan</button>
            </form>
        @endif
    </section>
    <section class="bg-white rounded-[22px] p-5 sm:p-6 border border-red-200 shadow-warm space-y-3">
        <h3 class="font-serif font-bold text-lg text-brown-900">Batalkan pesanan (UMKM tidak bisa memenuhi)</h3>
        <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" onsubmit="return confirm('Batalkan pesanan ini dan kembalikan stok?');" class="space-y-3">
            @csrf
            <label for="admin-cancellation-reason" class="block text-xs font-semibold">Alasan pembatalan (wajib)</label>
            <textarea id="admin-cancellation-reason" name="cancellation_reason" required minlength="5" maxlength="300" rows="3" class="w-full rounded-xl border-cream-300 text-xs">{{ old('cancellation_reason') }}</textarea>
            <x-input-error :messages="$errors->get('cancellation_reason')" />
            <button class="px-4 py-2 rounded-xl border border-red-300 text-red-700 text-xs font-semibold hover:bg-red-50 transition-colors">Batalkan pesanan</button>
        </form>
    </section>
@endif
