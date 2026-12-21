<x-public-layout>
    <x-slot name="title">Riwayat Pesanan</x-slot>

    <x-page-header eyebrow="RIWAYAT PESANAN" title="Pesanan Anda" subtitle="Pantau status pesanan dan pembayaran di sini." />

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('success'))
            <div class="mb-5 p-4 rounded-2xl bg-sage-100 text-sage-800 text-sm font-semibold">{{ session('success') }}</div>
        @endif
        @if ($orders->isEmpty())
            <div class="rounded-3xl bg-white border border-cream-200 p-12 text-center shadow-warm max-w-md mx-auto">
                <h2 class="font-serif font-bold text-2xl text-brown-900 mb-2">Belum ada pesanan</h2>
                <p class="text-sm text-brown-600 mb-6">Anda belum memiliki transaksi pesanan.</p>
                <a href="{{ route('products.index') }}"
                   class="inline-flex px-6 py-3 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors">
                    Mulai Belanja
                </a>
            </div>
        @else
            <div class="space-y-5">
                @foreach ($orders as $order)
                    <a href="{{ route('orders.show', $order) }}"
                       class="block rounded-3xl bg-white border border-cream-200 p-6 hover:border-terracotta-dark transition-colors">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3 pb-3 border-b border-cream-100">
                            <div>
                                <span class="font-serif font-bold text-xl text-brown-900">#{{ $order->order_number }}</span>
                                <span class="ml-2 text-xs text-brown-400">{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <span class="px-4 py-1.5 rounded-full text-sm font-bold border {{ \App\Services\OrderService::statusBadgeClass($order->status) }}">
                                {{ \App\Services\OrderService::statusLabel($order->status) }}
                            </span>
                        </div>
                        @if ($order->umkm)
                            <div class="mb-3 flex items-center gap-3"><span class="w-10 h-10 rounded-full bg-sage-500 text-white flex items-center justify-center font-bold">{{ mb_strtoupper(mb_substr($order->umkm->name, 0, 1)) }}</span><div><p class="font-bold text-brown-900">Dari {{ $order->umkm->name }} - {{ $order->umkm->region }}</p><p class="text-sm font-semibold text-sage-700">{{ $order->umkm->region }}</p></div></div>
                        @endif
                        @if ($order->isPickup()) <p class="mb-3 text-xs">{{ $order->delivery_address }}</p> @endif
                        <div class="flex flex-wrap items-center justify-between gap-4 text-xs sm:text-sm">
                            <div class="text-brown-600">
                                <span>{{ $order->items->sum('quantity') }} item</span>
                                <span class="mx-1.5">•</span>
                                <span>{{ $order->isDelivery() ? 'Diantar' : 'Ambil sendiri' }}</span>
                                <span class="mx-1.5">•</span>
                                <span>{{ $order->isCod() ? 'COD' : 'Transfer / QRIS' }}</span>
                            </div>
                            <div class="font-serif font-bold text-2xl text-terracotta-dark">
                                Rp{{ number_format($order->getTotal(), 0, ',', '.') }}
                            </div>
                        </div>
                        @if (in_array($order->status, [\App\Models\Order::STATUS_PENDING_PAYMENT, \App\Models\Order::STATUS_PAYMENT_REJECTED]))
                            <div class="mt-4 rounded-2xl bg-terracotta-50 px-4 py-3 font-bold text-terracotta-700">Bayar sekarang</div>
                        @elseif ($order->status === \App\Models\Order::STATUS_READY_FOR_PICKUP)
                            <div class="mt-4 rounded-2xl bg-sage-100 px-4 py-3 font-bold text-sage-800">Pesanan Anda siap diambil</div>
                        @endif
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</x-public-layout>
