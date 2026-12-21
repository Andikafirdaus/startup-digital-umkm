<x-admin-layout>
    <x-slot name="header">Pengembalian Dana</x-slot>
    <a href="{{ route('admin.refunds.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-terracotta-dark hover:underline">
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m14 6-6 6 6 6"/></svg>
        Daftar pengembalian dana
    </a>
    @if ($errors->any())
        <div class="my-4 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
    @endif
    <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:items-start">
        <section class="min-w-0 space-y-4 rounded-[22px] border border-cream-200 bg-white p-5 text-sm shadow-warm sm:p-6">
            <h2 class="font-serif text-xl font-bold text-brown-900">Rincian pengembalian dana</h2>
            <a href="{{ route('admin.orders.show', $refund->order) }}" class="font-semibold text-terracotta-dark hover:underline">Pesanan #{{ $refund->order->order_number }}</a>
            <div class="space-y-2 break-words">
                <p>Pemohon: {{ $refund->user->name }}</p>
                <p>Jumlah: <strong class="font-serif text-xl text-terracotta-dark">Rp{{ number_format($refund->amount, 0, ',', '.') }}</strong></p>
                <p>Alasan: {{ $refund->reason }}</p>
                <p>Diajukan: {{ $refund->requested_at->format('d M Y, H:i') }}</p>
            </div>
            <div class="space-y-2 rounded-xl border border-cream-200 bg-cream-50 p-4 break-words">
                <p>Bank / dompet digital: {{ $refund->bank_name }}</p>
                <p>Nama pemilik rekening: {{ $refund->account_name }}</p>
                <p>Nomor rekening: {{ $refund->account_number }}</p>
            </div>
            @if ($refund->admin_note)<p class="break-words">Catatan admin: {{ $refund->admin_note }}</p>@endif
            @if ($refund->proof_path)
                <x-proof-preview :src="route('refunds.proof', $refund)" :name="basename($refund->proof_path)" :is-image="in_array(strtolower(pathinfo($refund->proof_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])" />
            @endif
        </section>

        <section class="min-w-0 space-y-4 rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
            <h2 class="font-serif text-xl font-bold text-brown-900">Status &amp; tindakan</h2>
            <span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ match ($refund->status) {
                \App\Models\Refund::STATUS_REQUESTED, \App\Models\Refund::STATUS_APPROVED => 'bg-amber-100 text-amber-800',
                \App\Models\Refund::STATUS_COMPLETED => 'bg-sage-100 text-sage-800',
                default => 'bg-rose-100 text-rose-700',
            } }}">{{ \App\Models\Refund::statusLabel($refund->status) }}</span>
            @if ($refund->status === \App\Models\Refund::STATUS_REQUESTED)
                <form method="POST" action="{{ route('admin.refunds.update', $refund) }}">
                    @csrf
                    <button name="decision" value="approve" class="py-2.5 px-4 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700">Setujui pengembalian dana</button>
                </form>
                <form method="POST" action="{{ route('admin.refunds.update', $refund) }}" class="space-y-3 border-t border-cream-100 pt-4">
                    @csrf
                    <label for="admin-note" class="block text-xs font-semibold">Alasan penolakan (wajib, maksimal 500 karakter)</label>
                    <textarea id="admin-note" name="admin_note" required maxlength="500" class="w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">{{ old('admin_note') }}</textarea>
                    <button name="decision" value="reject" class="py-2.5 px-4 rounded-xl text-xs font-semibold border border-red-300 text-red-700 hover:bg-red-50">Tolak pengembalian dana</button>
                </form>
            @elseif ($refund->status === \App\Models\Refund::STATUS_APPROVED)
                <form method="POST" action="{{ route('admin.refunds.update', $refund) }}" enctype="multipart/form-data" class="space-y-4 border-t border-cream-100 pt-4">
                    @csrf
                    <p class="text-sm">Transfer dana secara manual ke rekening di atas. Setelah berhasil, unggah bukti transfer di sini.</p>
                    <label for="refund-proof" class="block text-xs font-semibold">Bukti transfer (JPG, JPEG, PNG, atau PDF; maksimal 5 MB)</label>
                    <input id="refund-proof" type="file" name="proof_file" required accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-brown-700 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-cream-100">
                    <button name="decision" value="complete" class="py-2.5 px-4 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700">Tandai sudah ditransfer</button>
                </form>
            @endif
        </section>
    </div>
</x-admin-layout>
