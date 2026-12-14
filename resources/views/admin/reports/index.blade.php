<x-admin-layout>
    <x-slot name="header">Laporan per UMKM</x-slot>
    @include('admin.reports.filters')
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach ([['Pesanan selesai', $report['total']['orders_count']], ['Total penjualan', 'Rp'.number_format($report['total']['sales'], 0, ',', '.')], ['Pendapatan admin', 'Rp'.number_format($report['total']['admin_income'], 0, ',', '.')], ['Total bagian UMKM', 'Rp'.number_format($report['total']['umkm_share'], 0, ',', '.')]] as $card)
            <div class="bg-white rounded-2xl p-4 border border-cream-200"><p class="text-xs text-brown-500">{{ $card[0] }}</p><p class="font-serif font-bold text-lg text-brown-900 mt-1">{{ $card[1] }}</p></div>
        @endforeach
    </div>
    <div class="mb-4"><a href="{{ route('admin.reports.export', ['start' => $start, 'end' => $end]) }}" class="inline-block px-4 py-2 rounded-xl bg-sage text-white text-xs font-semibold">Unduh CSV</a></div>
    <div class="bg-white rounded-3xl border border-cream-200 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-cream-50 border-b border-cream-200"><tr>
                <th class="px-4 py-3">UMKM</th><th class="px-4 py-3">Pesanan (Transfer/COD)</th><th class="px-4 py-3">Penjualan</th><th class="px-4 py-3">Bagian UMKM</th><th class="px-4 py-3">Pendapatan admin</th><th class="px-4 py-3">Saldo</th><th class="px-4 py-3">Sudah diselesaikan</th><th class="px-4 py-3">Sisa belum diselesaikan</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-cream-100">
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $row['umkm']->name }}</td>
                        <td class="px-4 py-3">{{ $row['total']['orders_count'] }} ({{ $row['total']['transfer_count'] }}/{{ $row['total']['cod_count'] }})</td>
                        <td class="px-4 py-3">Rp{{ number_format($row['total']['sales'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($row['total']['umkm_share'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($row['total']['admin_income'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 font-semibold">{{ \App\Services\UmkmReportService::balanceLabel($row['total']['balance']) }}</td>
                        <td class="px-4 py-3">{{ \App\Services\UmkmReportService::balanceLabel($row['settled']['balance']) }} ({{ $row['settled']['orders_count'] }})</td>
                        <td class="px-4 py-3">{{ \App\Services\UmkmReportService::balanceLabel($row['unsettled']['balance']) }} ({{ $row['unsettled']['orders_count'] }})</td>
                        <td class="px-4 py-3"><a href="{{ route('admin.reports.show', ['umkm' => $row['umkm'], 'start' => $start, 'end' => $end]) }}" class="text-terracotta font-semibold">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-brown-400">Belum ada pesanan selesai pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
<p class="px-4 py-3 text-xs text-brown-500">Harga jual = yang dibayar pembeli untuk barang (tanpa ongkir). Harga UMKM = bagian UMKM untuk barang. Pendapatan admin = harga jual − harga UMKM. Bagian UMKM = harga UMKM + ongkir.</p>
    </div>
</x-admin-layout>
