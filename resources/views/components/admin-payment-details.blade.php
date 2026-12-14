@props(['amount' => null])
@php $paymentSettings = \App\Models\StoreSetting::query()->first(); @endphp
<div class="p-4 rounded-xl bg-cream-50 border border-cream-200 space-y-2 text-xs">
    <h3 class="font-semibold text-sm">Tujuan pembayaran admin</h3>
    @if ($paymentSettings?->payment_account_number || $paymentSettings?->payment_qris_path)
        @if ($paymentSettings->payment_account_number)
            <p>Bank: <strong>{{ $paymentSettings->payment_bank_name }}</strong></p>
            <p>Nama pemilik: <strong>{{ $paymentSettings->payment_account_name }}</strong></p>
            <div class="flex flex-wrap items-center gap-2">
                <span>Nomor rekening: <strong>{{ $paymentSettings->payment_account_number }}</strong></span>
                <button type="button" class="px-3 py-1 rounded-lg bg-cream-200 font-semibold" data-copy-account="{{ $paymentSettings->payment_account_number }}">Salin</button>
                <span data-copy-message role="status"></span>
            </div>
        @endif
        @if ($paymentSettings->payment_qris_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($paymentSettings->payment_qris_path))
            <img src="{{ asset('storage/'.$paymentSettings->payment_qris_path) }}" alt="QRIS pembayaran admin Toples Lokal" class="max-w-full w-56 rounded-xl border border-cream-200">
        @else
            <p>QRIS belum tersedia, gunakan nomor rekening di atas.</p>
        @endif
        @if ($amount !== null)
            <p>Nominal pesanan ini: <strong>Rp{{ number_format($amount, 0, ',', '.') }}</strong></p>
        @else
            <p>Bayar sesuai total masing-masing pesanan pada ringkasan. Nominal akhir ditampilkan setelah pesanan dibuat.</p>
        @endif
        <p>Transfer sesuai nominal tepat dan unggah bukti sebelum batas bayar.</p>
    @else
        <p>Rekening pembayaran belum diatur admin. Hubungi admin lewat WhatsApp.</p>
        <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}" target="_blank" rel="noopener noreferrer" class="inline-block px-4 py-2 rounded-xl bg-sage text-white">Tanya admin lewat WhatsApp</a>
    @endif
</div>
@once
<script>
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy-account]');
        if (!button) return;
        const message = button.parentElement.querySelector('[data-copy-message]');
        try {
            await navigator.clipboard.writeText(button.dataset.copyAccount);
            message.textContent = 'Nomor rekening disalin.';
        } catch (error) {
            message.textContent = 'Belum bisa menyalin. Silakan salin nomor rekening secara manual.';
        }
    });
</script>
@endonce
