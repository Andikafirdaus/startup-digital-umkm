<x-public-layout>
    <x-slot name="title">Riwayat Pesanan</x-slot>

    <div class="bg-cream-100/60 border-b border-cream-200 py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="font-serif font-bold text-3xl text-brown-900 mb-1">Riwayat Pesanan</h1>
            <p class="text-xs sm:text-sm text-brown-600">Pantau status pesanan dan pembayaran Anda di sini.</p>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if (session('success'))
            <div class="mb-5 p-4 rounded-2xl bg-sage-50 text-sage-800 text-sm">{{ session('success') }}</div>
        @endif
        @if ($orders->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-cream-200 shadow-warm max-w-md mx-auto">
                <h2 class="font-serif font-bold text-xl text-brown-900 mb-2">Belum Ada Pesanan</h2>
                <p class="text-xs text-brown-500 mb-6">Anda belum memiliki transaksi pesanan.</p>
                <a href="{{ route('products.index') }}"
                   class="inline-flex px-6 py-3 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors">
                    Mulai Belanja
                </a>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($orders as $order)
                    <a href="{{ route('orders.show', $order) }}"
                       class="block bg-white rounded-2xl p-5 border border-cream-200 shadow-warm hover:border-terracotta/50 transition-colors">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-3 pb-3 border-b border-cream-100">
                            <div>
                                <span class="font-serif font-bold text-base text-brown-900">#{{ $order->order_number }}</span>
                                <span class="ml-2 text-xs text-brown-400">{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold border {{ \App\Services\OrderService::statusBadgeClass($order->status) }}">
                                {{ \App\Services\OrderService::statusLabel($order->status) }}
                            </span>
                        </div>
                        @if ($order->umkm)
                            <p class="mb-3 text-xs font-semibold">Dari {{ $order->umkm->name }} - {{ $order->umkm->region }}</p>
                        @endif
                        @if ($order->isPickup()) <p class="mb-3 text-xs">{{ $order->delivery_address }}</p> @endif
                        <div class="flex flex-wrap items-center justify-between gap-4 text-xs sm:text-sm">
                            <div class="text-brown-600">
                                <span>{{ $order->items->sum('quantity') }} item</span>
                                <span class="mx-1.5">•</span>
                                <span>{{ $order->isDelivery() ? 'Delivery' : 'Pickup' }}</span>
                                <span class="mx-1.5">•</span>
                                <span>{{ $order->isCod() ? 'COD' : 'Transfer / QRIS' }}</span>
                            </div>
                            <div class="font-serif font-bold text-base text-terracotta">
                                Rp{{ number_format($order->getTotal(), 0, ',', '.') }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</x-public-layout>
