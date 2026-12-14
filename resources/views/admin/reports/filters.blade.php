<form method="GET" class="flex flex-wrap items-end gap-3 mb-5 text-xs">
    <label>Dari <input type="date" name="start" value="{{ $start }}" class="rounded-xl border-cream-300"></label>
    <label>Sampai <input type="date" name="end" value="{{ $end }}" class="rounded-xl border-cream-300"></label>
    <button class="px-4 py-2 rounded-xl bg-terracotta text-white">Terapkan</button>
    @foreach (['Bulan ini' => [now()->startOfMonth(), now()->endOfMonth()], 'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()], '7 hari' => [now()->subDays(6), now()]] as $label => $dates)
        <a class="px-3 py-2 rounded-xl bg-cream-200" href="{{ request()->url().'?'.http_build_query(['start' => $dates[0]->toDateString(), 'end' => $dates[1]->toDateString()]) }}">{{ $label }}</a>
    @endforeach
</form>
<x-input-error :messages="$errors->all()" />
@if ($report['legacy_count'])
    <p class="mb-4 p-3 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $report['legacy_count'] }} pesanan selesai tidak dihitung: data lama tanpa harga UMKM.</p>
@endif
