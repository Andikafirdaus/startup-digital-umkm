<div>
    @if (! \App\Models\Umkm::exists())
        <p class="mb-3 p-3 rounded-xl bg-amber-50 text-xs">Belum ada UMKM. Tambah UMKM dulu. <a href="{{ route('admin.umkms.create') }}" class="text-terracotta-dark underline">Tambah UMKM</a></p>
    @endif
    <x-input-label for="umkm_id" value="UMKM pembuat *" class="!font-semibold !text-brown-800" />
    <select id="umkm_id" name="umkm_id" required class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">
        <option value="">Pilih UMKM aktif</option>
        @foreach ($umkms as $umkm)
            <option value="{{ $umkm->id }}" @selected(old('umkm_id', $product->umkm_id ?? null) == $umkm->id)>{{ $umkm->name }} - {{ $umkm->region }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('umkm_id')" class="mt-1" />
    <div class="mt-3 rounded-xl border border-sage-200 bg-sage-50 p-3 text-xs">
        <p class="text-sage-800">Pratinjau harga jual: <strong id="selling-price">&mdash;</strong> (mark up {{ $markupPercent }}%).</p>
        <p class="text-brown-600 mt-1">Harga jual dibulatkan ke atas ke kelipatan Rp500 dan dihitung kembali saat disimpan.</p>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('base_price');
        const update = () => {
            const base = Math.max(0, Number(input.value) || 0);
            const basisPoints = Math.round(Number(@json($markupPercent)) * 100);
            const price = Math.max(base, Math.ceil(base * (10000 + basisPoints) / 5000000) * 500);
            document.getElementById('selling-price').textContent = 'Rp' + price.toLocaleString('id-ID');
        };
        input.addEventListener('input', update);
        update();
    });
</script>
