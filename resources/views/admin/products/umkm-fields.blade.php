<div>
    @if (! \App\Models\Umkm::exists())
        <p class="p-3 rounded-xl bg-amber-50">Belum ada UMKM. Tambah UMKM dulu. <a href="{{ route('admin.umkms.create') }}" class="text-terracotta underline">Tambah UMKM</a></p>
    @endif
    <x-input-label for="umkm_id" value="UMKM pembuat *" />
    <select id="umkm_id" name="umkm_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
        <option value="">Pilih UMKM aktif</option>
        @foreach ($umkms as $umkm)
            <option value="{{ $umkm->id }}" @selected(old('umkm_id', $product->umkm_id ?? null) == $umkm->id)>{{ $umkm->name }} - {{ $umkm->region }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('umkm_id')" class="mt-1" />
    <p class="mt-3">Pratinjau harga jual: <strong id="selling-price">—</strong> (mark up {{ $markupPercent }}%).</p>
    <p class="text-brown-500 mt-1">Harga jual dibulatkan ke atas ke kelipatan Rp500 dan dihitung kembali saat disimpan.</p>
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
