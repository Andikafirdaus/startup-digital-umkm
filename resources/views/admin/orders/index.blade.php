<x-admin-layout>
    <x-slot name="header">Kelola Pesanan</x-slot>
    <x-slot name="subtitle">Pantau pesanan dan tindak lanjuti pembelian</x-slot>

    @if (session('success'))
        <div class="mb-5 p-4 rounded-2xl bg-sage-50 border border-sage-200 text-sage-800 text-xs font-medium">{{ session('success') }}</div>
    @endif

    {{-- Tabs --}}
    <div class="rounded-[22px] border border-cream-200 bg-white p-4 sm:p-5 mb-6 space-y-4">
        <nav aria-label="Filter status pesanan" class="flex flex-wrap gap-2 text-xs">
            @php
                $tabs = [
                    'cancellation_requested' => ['label' => 'Pengajuan pembatalan', 'count' => $counts['cancellation_requested']],
                    'all'                    => ['label' => 'Semua', 'count' => $counts['all']],
                    'pending_payment'        => ['label' => 'Menunggu Bayar', 'count' => $counts['pending_payment']],
                    'awaiting_verification'  => ['label' => 'Perlu tindakan', 'count' => $counts['awaiting_verification']],
                    'processing'             => ['label' => 'Diproses', 'count' => $counts['processing']],
                    'shipped'                => ['label' => 'Dikirim / Siap', 'count' => $counts['shipped']],
                    'finished'               => ['label' => 'Selesai / Batal', 'count' => $counts['finished']],
                ];
            @endphp
            @foreach ($tabs as $key => $t)
                <a href="{{ route('admin.orders.index', ['tab' => $key, 'umkm_id' => request('umkm_id')]) }}"
                   @if ($tab === $key) aria-current="page" @endif
                   class="px-3.5 py-2 rounded-full border font-semibold transition-colors {{ $tab === $key ? 'border-terracotta-dark bg-terracotta-dark text-white' : 'border-cream-200 bg-cream-50 text-brown-700 hover:bg-cream-100' }}">
                    {{ $t['label'] }} ({{ $t['count'] }})
                </a>
            @endforeach
        </nav>
        <form method="GET" class="flex flex-wrap items-center gap-2.5 border-t border-cream-100 pt-4 text-xs">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <select name="umkm_id" aria-label="Filter UMKM" class="w-full sm:w-64 rounded-xl border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
                <option value="">Semua UMKM</option>
                @foreach ($umkms as $umkm)
                    <option value="{{ $umkm->id }}" @selected(request('umkm_id') == $umkm->id)>{{ $umkm->name }}</option>
                @endforeach
            </select>
            <button class="px-4 py-2 rounded-xl bg-cream-100 font-semibold text-brown-800 hover:bg-cream-200">Terapkan</button>
        </form>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-[22px] border border-cream-200 shadow-warm overflow-hidden">
        @if ($orders->isEmpty())
            <div class="p-12 text-center text-sm text-brown-400">Belum ada pesanan pada tab ini.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                    <tr class="bg-cream-50 border-b border-cream-200">
                        <th class="px-5 py-4 font-semibold text-brown-800">No. Pesanan</th>
                        <th class="px-5 py-4 font-semibold text-brown-800">Pembeli</th>
                        <th class="px-5 py-4 font-semibold text-brown-800">Metode</th>
                        <th class="px-5 py-4 font-semibold text-brown-800">Total</th>
                        <th class="px-5 py-4 font-semibold text-brown-800">Status</th>
                        <th class="px-5 py-4 font-semibold text-brown-800">Tgl</th>
                        <th class="px-5 py-4"></th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-cream-100">
                    @foreach ($orders as $order)
                        <tr class="hover:bg-cream-50/50 transition-colors">
                            <td class="px-5 py-4">
                                <span class="font-serif font-bold text-brown-900">#{{ $order->order_number }}</span>
                                <p class="text-brown-600 mt-1">UMKM: {{ $order->umkm?->name ?? 'Belum tercatat (pesanan lama)' }}</p>
                                @if ($order->status === \App\Models\Order::STATUS_CONFIRMED && ! $order->forwarded_at)
                                    <p class="text-amber-700 mt-1 font-semibold">Belum diteruskan</p>
                                @endif
                                <p class="text-brown-400 mt-0.5">{{ $order->items->sum('quantity') }} item</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-brown-900">{{ $order->user?->name ?? '-' }}</p>
                                <p class="text-brown-500 mt-0.5">{{ $order->user?->phone ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="font-medium text-brown-900">{{ $order->isDelivery() ? 'Delivery' : 'Pickup' }}</span>
                                <p class="text-brown-500 mt-0.5">{{ $order->isCod() ? 'COD' : 'Transfer' }}</p>
                            </td>
                            <td class="px-5 py-4 font-serif font-bold text-sm text-brown-900">
                                Rp{{ number_format($order->getTotal(), 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ \App\Services\OrderService::statusBadgeClass($order->status) }}">
                                    {{ \App\Services\OrderService::statusLabel($order->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-brown-500">
                                {{ $order->created_at->format('d M') }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="inline-block px-3.5 py-1.5 rounded-lg text-xs font-semibold text-terracotta hover:bg-terracotta hover:text-white transition-colors border border-terracotta">
                                    Kelola
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-cream-200">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>
