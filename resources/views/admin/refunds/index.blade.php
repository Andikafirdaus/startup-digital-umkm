<x-admin-layout>
    <x-slot name="header">Pengembalian Dana</x-slot>
    <x-slot name="subtitle">Pantau pengajuan dan tindak lanjut dana pembeli</x-slot>

    <section class="bg-white rounded-[22px] border border-cream-200 shadow-warm overflow-hidden">
        <form method="GET" class="flex flex-wrap items-center gap-3 px-5 py-4 sm:px-6 text-xs">
            <label for="refund-status" class="font-semibold text-brown-800">Status pengembalian dana</label>
            <select id="refund-status" name="status" class="rounded-full border-cream-300 bg-cream-50 px-3 py-2 text-xs focus:border-terracotta focus:ring-terracotta">
                <option value="">Semua status</option>
                @foreach (array_keys(\App\Models\Refund::TRANSITIONS) as $value)
                    <option value="{{ $value }}" @selected($status === $value)>{{ \App\Models\Refund::statusLabel($value) }}</option>
                @endforeach
            </select>
            <button class="rounded-full bg-terracotta-dark px-4 py-2 text-xs font-semibold text-white hover:bg-terracotta-700">Tampilkan</button>
        </form>

        <div class="overflow-x-auto border-t border-cream-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream-100 text-brown-700">
                    <tr>
                        <th class="px-5 py-3">Pesanan</th>
                        <th class="px-5 py-3">Pembeli</th>
                        <th class="px-5 py-3 text-right">Jumlah</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Diajukan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cream-100">
                    @forelse ($refunds as $refund)
                        <tr class="transition-colors hover:bg-cream-50">
                            <td class="px-5 py-4 font-semibold text-brown-900">
                                <a href="{{ route('admin.refunds.show', $refund) }}" class="font-serif text-sm font-bold text-terracotta-dark hover:underline">#{{ $refund->order->order_number }}</a>
                            </td>
                            <td class="px-5 py-4 text-brown-800">{{ $refund->user->name }}</td>
                            <td class="px-5 py-4 text-right font-semibold text-brown-900">Rp{{ number_format($refund->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ match ($refund->status) {
                                    \App\Models\Refund::STATUS_REQUESTED, \App\Models\Refund::STATUS_APPROVED => 'bg-amber-100 text-amber-800',
                                    \App\Models\Refund::STATUS_COMPLETED => 'bg-sage-100 text-sage-800',
                                    default => 'bg-rose-100 text-rose-700',
                                } }}">{{ \App\Models\Refund::statusLabel($refund->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-brown-500">{{ $refund->requested_at->format('d M Y, H:i') }}</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('admin.refunds.show', $refund) }}" class="font-semibold text-terracotta-dark hover:underline">Tinjau</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="font-serif text-lg font-bold text-brown-900">Belum ada pengajuan</p>
                                <p class="mt-1 text-brown-500">Belum ada pengajuan pengembalian dana untuk status ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($refunds->hasPages())
            <div class="border-t border-cream-100 p-4">{{ $refunds->links() }}</div>
        @endif
    </section>
</x-admin-layout>
