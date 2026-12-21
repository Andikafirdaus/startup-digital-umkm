<h2 class="font-serif font-bold text-lg text-brown-900 mb-3">Perlu tindakan</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-7">
    @foreach ($actionItems as $action)
        <a href="{{ $action['link'] }}" class="rounded-[22px] p-5 border transition-all {{ $action['count'] > 0 ? 'bg-amber-50 border-amber-200' : 'bg-white border-cream-200' }}">
            <p class="text-xs font-medium {{ $action['count'] > 0 ? 'text-amber-800' : 'text-brown-500' }}">{{ $action['label'] }}</p>
            <p class="text-3xl font-serif font-bold mt-2 {{ $action['count'] > 0 ? 'text-amber-900' : 'text-brown-900' }}">{{ $action['count'] }}</p>
        </a>
    @endforeach
</div>

<h2 class="font-serif font-bold text-lg text-brown-900 mb-3">Ringkasan bulan ini</h2>
<div class="grid sm:grid-cols-3 gap-4 mb-7">
    @foreach ([['Total penjualan (harga jual)', 'Rp'.number_format($dashboard['month']['sales'], 0, ',', '.'), 'text-brown-900', 'bg-white border-cream-200'], ['Pendapatan admin', 'Rp'.number_format($dashboard['month']['admin_income'], 0, ',', '.'), 'text-sage-800', 'bg-sage-100 border-sage-200'], ['Jumlah pesanan selesai', $dashboard['month']['orders_count'], 'text-brown-900', 'bg-white border-cream-200']] as $card)
        <div class="rounded-[22px] p-5 border {{ $card[3] }}"><p class="text-xs text-brown-500">{{ $card[0] }}</p><p class="text-xl font-serif font-bold mt-2 {{ $card[2] }}">{{ $card[1] }}</p></div>
    @endforeach
</div>

<section class="bg-white rounded-[22px] p-6 border border-cream-200 shadow-warm mb-7">
    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">Saldo belum diselesaikan</h2>
    <div class="grid sm:grid-cols-2 gap-4 text-sm">
        <div class="rounded-2xl bg-cream-100 p-4">
            <p class="text-xs text-brown-500">Admin harus bayar ke UMKM</p>
            <p class="text-2xl font-serif font-bold text-brown-900 mt-1">Rp{{ number_format($dashboard['to_umkm'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl bg-rose-50 p-4">
            <p class="text-xs text-rose-700">UMKM harus setor ke admin</p>
            <p class="text-2xl font-serif font-bold text-rose-900 mt-1">Rp{{ number_format($dashboard['to_admin'], 0, ',', '.') }}</p>
        </div>
    </div>
    <a href="{{ route('admin.reports.index') }}" class="text-xs text-terracotta font-semibold hover:text-terracotta-dark inline-block mt-4">Lihat Laporan</a>
</section>
<section class="bg-white rounded-[22px] p-6 border border-cream-200 shadow-warm mb-6">
    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">Penjualan 30 hari terakhir</h2>
    @php
        $daily = $dashboard['daily'];
        $maxSales = max(array_column($daily, 'sales') ?: [0]);
        $shortRupiah = static function ($value) {
            $divisor = $value >= 1000000 ? 1000000 : ($value >= 1000 ? 1000 : 1);
            $number = rtrim(rtrim(number_format($value / $divisor, 1, ',', '.'), '0'), ',');
            return 'Rp'.$number.($divisor === 1000000 ? ' jt' : ($divisor === 1000 ? ' rb' : ''));
        };
    @endphp
    @if ($maxSales <= 0)
        <p class="text-sm text-brown-500">Belum ada penjualan selesai dalam 30 hari terakhir</p>
    @else
        @php
            $lastIndex = count($daily) - 1;
            $peakIndex = array_search($maxSales, array_values(array_column($daily, 'sales')));
        @endphp
        <div class="overflow-x-auto">
            <svg viewBox="0 0 640 230" role="img" aria-label="Grafik harga jual per hari selama 30 hari terakhir" class="w-full h-auto min-w-[480px]">
                @foreach ([0, 1, 2, 3] as $tick)
                    @php $y = 200 - $tick / 3 * 150; @endphp
                    <line x1="80" y1="{{ $y }}" x2="620" y2="{{ $y }}" stroke="#e9dfd1" />
                    <text x="70" y="{{ $y + 4 }}" text-anchor="end" font-size="8" fill="#725641">{{ $shortRupiah($maxSales * $tick / 3) }}</text>
                @endforeach
                <line x1="80" y1="50" x2="80" y2="200" stroke="#bca58b" />
                @foreach ($daily as $date => $amount)
                    @php
                        $height = $amount['sales'] / $maxSales * 150;
                        $x = 90 + $loop->index / max(1, $lastIndex) * 520;
                    @endphp
                    <rect x="{{ $x - 5 }}" y="{{ 200 - $height }}" width="10" rx="2" height="{{ $height }}" class="fill-terracotta"><title>{{ $date }}: Rp{{ number_format($amount['sales'], 0, ',', '.') }}</title></rect>
                    @if ($loop->index === $peakIndex)
                        <text x="{{ $x }}" y="25" text-anchor="{{ $x < 200 ? 'start' : ($x > 500 ? 'end' : 'middle') }}" font-size="8" font-weight="bold" class="fill-terracotta">{{ $shortRupiah($maxSales) }} · {{ \Carbon\Carbon::parse($date)->format('d/m') }}</text>
                        <circle cx="{{ $x }}" cy="50" r="4" class="fill-terracotta" />
                    @endif
                    @if (in_array($loop->index, [0, (int) floor($lastIndex / 2), $lastIndex]))
                        <text x="{{ $x }}" y="220" text-anchor="middle" font-size="8" fill="#725641">{{ \Carbon\Carbon::parse($date)->format('d/m') }}</text>
                    @endif
                @endforeach
            </svg>
        </div>
    @endif
</section>
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <section class="bg-white rounded-[22px] p-6 border border-cream-200 shadow-warm">
        <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">Penjualan per UMKM bulan ini</h2>
        @forelse ($dashboard['top_umkm'] as $row)
            <div class="mb-4 text-xs"><p class="flex justify-between gap-3 mb-2"><span>{{ $row['name'] }}</span><strong>Rp{{ number_format($row['sales'], 0, ',', '.') }}</strong></p>
                <div class="bg-cream-100 rounded-full h-2"><div class="bg-terracotta rounded-full h-2" style="width: {{ $row['sales'] / max(1, $dashboard['top_umkm']->max('sales')) * 100 }}%"></div></div>
            </div>
        @empty
            <p class="text-sm text-brown-500">Belum ada penjualan selesai bulan ini</p>
        @endforelse
    </section>
    <section class="bg-white rounded-[22px] p-6 border border-cream-200 shadow-warm">
        <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">Produk terlaris bulan ini</h2>
        @forelse ($dashboard['top_products'] as $row)
            <div class="flex justify-between gap-3 py-3 text-xs border-b border-cream-100 last:border-0"><div><p class="font-semibold text-brown-900">{{ $row['name'] }}</p><p class="text-brown-500">{{ $row['umkm_name'] }}</p></div><strong class="self-start shrink-0 rounded-full bg-cream-100 px-2.5 py-1 text-brown-700">{{ $row['quantity'] }} terjual</strong></div>
        @empty
            <p class="text-sm text-brown-500">Belum ada penjualan selesai bulan ini</p>
        @endforelse
    </section>
</div>
