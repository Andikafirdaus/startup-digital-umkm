<x-admin-layout>
    <x-slot name="header">Laporan UMKM: {{ $umkm->name }}</x-slot>
    @include('admin.reports.filters')
    <div class="bg-white rounded-3xl p-5 border border-cream-200 mb-6 flex flex-wrap justify-between gap-4 items-center text-xs">
        <div>
            <p class="text-brown-500">Saldo belum diselesaikan ({{ $report['unsettled']['orders_count'] }} pesanan)</p>
            <p class="font-serif font-bold text-lg text-brown-900 mt-1">{{ \App\Services\UmkmReportService::balanceLabel($report['unsettled']['balance']) }}</p>
        </div>
        @if ($report['unsettled']['orders_count'] > 0)
            <form method="POST" action="{{ route('admin.reports.settle', ['umkm' => $umkm, 'start' => $start, 'end' => $end]) }}" onsubmit="return confirm('Tandai pesanan belum diselesaikan pada rentang ini sebagai sudah dibayarkan/disetor?');" class="flex flex-wrap gap-2 items-center">
                @csrf
                <input name="note" maxlength="300" placeholder="Catatan penyelesaian (opsional)" class="rounded-xl border-cream-300 text-xs">
                <button class="px-4 py-2 rounded-xl bg-terracotta text-white font-semibold">Tandai sudah dibayarkan / disetor</button>
            </form>
        @endif
    </div>
    <div class="bg-white rounded-3xl border border-cream-200 overflow-x-auto mb-6">
        <table class="w-full text-xs text-left">
            <thead class="bg-cream-50 border-b border-cream-200"><tr>
                <th class="px-4 py-3">Pesanan</th><th class="px-4 py-3">Selesai</th><th class="px-4 py-3">Metode</th><th class="px-4 py-3">Harga jual</th><th class="px-4 py-3">Harga UMKM</th><th class="px-4 py-3">Ongkir</th><th class="px-4 py-3">Pendapatan admin</th><th class="px-4 py-3">Arah uang</th><th class="px-4 py-3">Penyelesaian</th>
            </tr></thead>
            <tbody class="divide-y divide-cream-100">
                @forelse ($report['orders'] as $order)
                    @php $amount = $service->amounts($order); @endphp
                    <tr>
                        <td class="px-4 py-3 font-semibold">#{{ $order->order_number }}</td>
                        <td class="px-4 py-3">{{ $order->completed_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3">{{ $order->isCod() ? 'COD' : 'Transfer' }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($amount['sales'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($amount['base'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($amount['shipping'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">Rp{{ number_format($amount['admin_income'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ \App\Services\UmkmReportService::balanceLabel($amount['balance']) }}</td>
                        <td class="px-4 py-3">{{ $order->settlement_id ? 'Sudah diselesaikan' : 'Belum diselesaikan' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-brown-400">Belum ada pesanan selesai pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
<p class="px-4 py-3 text-xs text-brown-500">Harga jual = yang dibayar pembeli untuk barang (tanpa ongkir). Harga UMKM = bagian UMKM untuk barang. Pendapatan admin = harga jual − harga UMKM. Bagian UMKM = harga UMKM + ongkir.</p>
    </div>
    <section class="bg-white rounded-3xl p-5 border border-cream-200">
        <h2 class="font-serif font-bold text-base mb-3">Riwayat penyelesaian</h2>
        @forelse ($history as $item)
            <div class="py-2 border-b border-cream-100 text-xs flex flex-wrap justify-between gap-2">
                <span>{{ $item->settled_at->format('d M Y, H:i') }} — <strong>{{ \App\Services\UmkmReportService::balanceLabel($item->direction === 'umkm_pays_admin' ? -$item->amount : $item->amount) }}</strong> ({{ $item->orders_count }} pesanan)</span>
                <span class="text-brown-500">{{ $item->note ?: 'Tanpa catatan' }} • {{ $item->admin?->name }}</span>
            </div>
        @empty
            <p class="text-xs text-brown-400">Belum ada riwayat penyelesaian.</p>
        @endforelse
    </section>
</x-admin-layout>
