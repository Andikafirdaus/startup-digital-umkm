<section class="min-w-0 rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
    <h2 class="font-serif font-bold text-lg text-brown-900">Rekening &amp; QRIS Pembayaran</h2>
    <p class="text-xs text-brown-500 mt-1">Rekening dan QRIS admin ini ditampilkan kepada pembeli untuk pembayaran transfer.</p>
    <form method="POST" action="{{ route('admin.delivery-settings.payment') }}" enctype="multipart/form-data" class="mt-4 space-y-4 text-xs">
        @csrf @method('PATCH')
        @foreach (['payment_bank_name' => 'Nama bank', 'payment_account_name' => 'Nama pemilik rekening', 'payment_account_number' => 'Nomor rekening'] as $field => $label)
            <div>
                <x-input-label :for="$field" :value="$label" class="!font-semibold !text-brown-800" />
                <x-admin-field :id="$field" :name="$field" :value="old($field, $settings?->$field)" :maxlength="$field === 'payment_account_number' ? 30 : 255" />
                <x-input-error :messages="$errors->get($field)" class="mt-1" />
            </div>
        @endforeach
        <div>
            <x-input-label for="payment_qris" value="Gambar QRIS (boleh kosong, maksimal 2 MB)" class="!font-semibold !text-brown-800" />
            <input id="payment_qris" name="payment_qris" type="file" accept="image/png,image/jpeg,image/webp" class="mt-2 block w-full rounded-xl border border-cream-300 text-xs text-brown-700 file:mr-3 file:border-0 file:bg-cream-100 file:px-3 file:py-2 file:font-semibold focus-visible:outline-terracotta">
            <x-input-error :messages="$errors->get('payment_qris')" class="mt-1" />
        </div>
        @if ($settings?->payment_qris_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings->payment_qris_path))
            <img src="{{ asset('storage/'.$settings->payment_qris_path) }}" alt="QRIS admin saat ini" class="w-40 max-w-full rounded-xl">
        @else
            <p>QRIS belum tersedia, gunakan nomor rekening di atas.</p>
        @endif
        @if ($settings?->payment_qris_path)
            <label class="flex items-center gap-2"><input type="checkbox" name="remove_qris" value="1"> Hapus QRIS</label>
        @endif
        <button class="px-5 py-3 rounded-xl font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700">Simpan rekening dan QRIS</button>
    </form>
</section>
