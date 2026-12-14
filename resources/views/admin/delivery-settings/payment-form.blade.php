<section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
    <h2 class="font-serif font-bold text-lg text-brown-900">Rekening &amp; QRIS Pembayaran</h2>
    <p class="text-xs text-brown-500 mt-1">Rekening dan QRIS admin ini ditampilkan kepada pembeli untuk pembayaran transfer.</p>
    <form method="POST" action="{{ route('admin.delivery-settings.payment') }}" enctype="multipart/form-data" class="mt-4 space-y-4 text-xs">
        @csrf @method('PATCH')
        @foreach (['payment_bank_name' => 'Nama bank', 'payment_account_name' => 'Nama pemilik rekening', 'payment_account_number' => 'Nomor rekening'] as $field => $label)
            <div>
                <x-input-label :for="$field" :value="$label" />
                <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $settings?->$field) }}" maxlength="{{ $field === 'payment_account_number' ? 30 : 255 }}" class="mt-1 w-full rounded-xl border-cream-300 text-sm">
                <x-input-error :messages="$errors->get($field)" />
            </div>
        @endforeach
        <div>
            <x-input-label for="payment_qris" value="Gambar QRIS (boleh kosong, maksimal 2 MB)" />
            <input id="payment_qris" name="payment_qris" type="file" accept="image/png,image/jpeg,image/webp" class="mt-2 w-full">
            <x-input-error :messages="$errors->get('payment_qris')" />
        </div>
        @if ($settings?->payment_qris_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings->payment_qris_path))
            <img src="{{ asset('storage/'.$settings->payment_qris_path) }}" alt="QRIS admin saat ini" class="w-40 max-w-full rounded-xl">
        @else
            <p>QRIS belum tersedia, gunakan nomor rekening di atas.</p>
        @endif
        @if ($settings?->payment_qris_path)
            <label class="flex items-center gap-2"><input type="checkbox" name="remove_qris" value="1"> Hapus QRIS</label>
        @endif
        <button class="px-5 py-3 rounded-xl font-semibold bg-terracotta text-white">Simpan rekening dan QRIS</button>
    </form>
</section>
