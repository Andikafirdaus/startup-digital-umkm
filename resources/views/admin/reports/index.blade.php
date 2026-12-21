<x-admin-layout>
    <x-slot name="header">Laporan per UMKM</x-slot>
    @include('admin.reports.filters')
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach ([['Pesanan selesai', $report['total']['orders_count']], ['Total penjualan', 'Rp'.number_format($report['total']['sales'], 0, ',', '.')], ['Pendapatan admin', 'Rp'.number_format($report['total']['admin_income'], 0, ',', '.')], ['Total bagian UMKM', 'Rp'.number_format($report['total']['umkm_share'], 0, ',', '.')]] as $card)
            <div class="rounded-[22px] p-5 border shadow-warm {{ $card[0] === 'Pendapatan admin' ? 'bg-sage-100 border-sage-200' : 'bg-white border-cream-200' }}"><p class="text-xs text-brown-500">{{ $card[0] }}</p><p class="font-serif font-bold text-2xl text-brown-900 mt-1">{{ $card[1] }}</p></div>
        @endforeach
    </div>
    <div class="mb-4"><a href="{{ route('admin.reports.export', ['start' => $start, 'end' => $end]) }}" class="inline-block px-4 py-2 rounded-xl bg-terracotta-dark text-white text-xs font-semibold hover:bg-terracotta-700">Unduh CSV</a></div>
    <div class="bg-white rounded-[22px] border border-cream-200 shadow-warm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-cream-100 border-b text-brown-800 border-cream-200"><tr>
                    <th class="px-4 py-3">UMKM</th><th class="px-4 py-3 text-right">Pesanan (Transfer/COD)</th><th class="px-4 py-3 text-right">Penjualan</th><th class="px-4 py-3 text-right">Bagian UMKM</th><th class="px-4 py-3 text-right">Pendapatan admin</th><th class="px-4 py-3 text-right">Saldo</th><th class="px-4 py-3 text-right">Sudah diselesaikan</th><th class="px-4 py-3 text-right">Sisa belum diselesaikan</th><th class="px-4 py-3"></th>
                </tr></thead>
                <tbody class="divide-y divide-cream-100">
                    @forelse ($report['rows'] as $row)
                        <tr class="transition-colors hover:bg-cream-50">
                            <td class="px-4 py-3 font-semibold">{{ $row['umkm']->name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['total']['orders_count'] }} ({{ $row['total']['transfer_count'] }}/{{ $row['total']['cod_count'] }})</td>
                            <td class="px-4 py-3 text-right tabular-nums">Rp{{ number_format($row['total']['sales'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">Rp{{ number_format($row['total']['umkm_share'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">Rp{{ number_format($row['total']['admin_income'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right"><span class="inline-block rounded-xl px-2.5 py-1 font-semibold {{ $row['total']['balance'] > 0 ? 'bg-sage-100 text-sage-800' : ($row['total']['balance'] < 0 ? 'bg-rose-100 text-rose-800' : 'bg-cream-100 text-brown-700') }}">{{ \App\Services\UmkmReportService::balanceLabel($row['total']['balance']) }}</span></td>
                            <td class="px-4 py-3 text-right"><span class="inline-block rounded-xl px-2.5 py-1 font-semibold {{ $row['settled']['balance'] > 0 ? 'bg-sage-100 text-sage-800' : ($row['settled']['balance'] < 0 ? 'bg-rose-100 text-rose-800' : 'bg-cream-100 text-brown-700') }}">{{ \App\Services\UmkmReportService::balanceLabel($row['settled']['balance']) }}</span> ({{ $row['settled']['orders_count'] }})</td>
                            <td class="px-4 py-3 text-right"><span class="inline-block rounded-xl px-2.5 py-1 font-semibold {{ $row['unsettled']['balance'] > 0 ? 'bg-sage-100 text-sage-800' : ($row['unsettled']['balance'] < 0 ? 'bg-rose-100 text-rose-800' : 'bg-cream-100 text-brown-700') }}">{{ \App\Services\UmkmReportService::balanceLabel($row['unsettled']['balance']) }}</span> ({{ $row['unsettled']['orders_count'] }})</td>
                            <td class="px-4 py-3"><a href="{{ route('admin.reports.show', ['umkm' => $row['umkm'], 'start' => $start, 'end' => $end]) }}" class="text-terracotta-dark font-semibold hover:underline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-brown-400">Belum ada pesanan selesai pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-cream-100 px-4 py-3 text-xs text-brown-500">Harga jual = yang dibayar pembeli untuk barang (tanpa ongkir). Harga UMKM = bagian UMKM untuk barang. Pendapatan admin = harga jual − harga UMKM. Bagian UMKM = harga UMKM + ongkir.</p>
    </div>
</x-admin-layout>
