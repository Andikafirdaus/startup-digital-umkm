<x-admin-layout>
    <x-slot name="header">Pengembalian Dana</x-slot>
    <form method="GET" class="flex flex-wrap gap-3 mb-6 text-xs">
        <label for="refund-status" class="font-semibold self-center">Status pengembalian dana</label>
        <select id="refund-status" name="status" class="rounded-xl border-cream-300 text-xs">
            <option value="">Semua status</option>
            @foreach (array_keys(\App\Models\Refund::TRANSITIONS) as $value)
                <option value="{{ $value }}" @selected($status === $value)>{{ \App\Models\Refund::statusLabel($value) }}</option>
            @endforeach
        </select>
        <button class="px-4 py-2 rounded-xl bg-terracotta text-white font-semibold">Tampilkan</button>
    </form>
    <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-4">
        @forelse ($refunds as $refund)
            <a href="{{ route('admin.refunds.show', $refund) }}" class="block border-b border-cream-100 pb-4 text-sm hover:text-terracotta">
                <span class="font-semibold">Pesanan #{{ $refund->order->order_number }}</span>
                <p>{{ $refund->user->name }} — Rp{{ number_format($refund->amount, 0, ',', '.') }}</p>
                <p class="text-xs">{{ \App\Models\Refund::statusLabel($refund->status) }} · {{ $refund->requested_at->format('d M Y, H:i') }}</p>
            </a>
        @empty
            <p class="text-sm text-brown-500">Belum ada pengajuan pengembalian dana untuk status ini.</p>
        @endforelse
        {{ $refunds->links() }}
    </div>
</x-admin-layout>
