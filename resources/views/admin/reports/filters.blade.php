<div class="mb-5 rounded-[22px] border border-cream-200 bg-white p-4 shadow-warm sm:px-5">
    <form method="GET" class="flex flex-wrap items-end gap-3 text-xs">
        <label class="font-semibold text-brown-800">Dari <x-admin-field type="date" name="start" :value="$start" /></label>
        <label class="font-semibold text-brown-800">Sampai <x-admin-field type="date" name="end" :value="$end" /></label>
        <button class="rounded-xl bg-terracotta-dark px-4 py-2.5 font-semibold text-white hover:bg-terracotta-700">Terapkan</button>
        <div class="flex flex-wrap gap-2">
            @foreach (['Bulan ini' => [now()->startOfMonth(), now()->endOfMonth()], 'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()], '7 hari' => [now()->subDays(6), now()]] as $label => $dates)
                <a class="rounded-full bg-cream-100 px-3 py-2 font-semibold text-brown-700 hover:bg-cream-200" href="{{ request()->url().'?'.http_build_query(['start' => $dates[0]->toDateString(), 'end' => $dates[1]->toDateString()]) }}">{{ $label }}</a>
            @endforeach
        </div>
    </form>
    <x-input-error :messages="$errors->all()" class="mt-3" />
</div>
@if ($report['legacy_count'])
    <p class="mb-4 p-3 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $report['legacy_count'] }} pesanan selesai tidak dihitung: data lama tanpa harga UMKM.</p>
@endif
