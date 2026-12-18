<x-admin-layout>
    <x-slot name="header">Pengembalian Dana</x-slot>
    <a href="{{ route('admin.refunds.index') }}" class="text-xs font-semibold text-terracotta hover:underline">← Daftar pengembalian dana</a>
    @if ($errors->any())
        <div class="my-4 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
    @endif
    <section class="mt-5 bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-3 text-sm">
        <h2 class="font-serif font-bold text-lg">{{ \App\Models\Refund::statusLabel($refund->status) }}</h2>
        <a href="{{ route('admin.orders.show', $refund->order) }}" class="text-terracotta font-semibold hover:underline">Pesanan #{{ $refund->order->order_number }}</a>
        <p>Pemohon: {{ $refund->user->name }}</p>
        <p>Jumlah: <strong>Rp{{ number_format($refund->amount, 0, ',', '.') }}</strong></p>
        <p>Alasan: {{ $refund->reason }}</p>
        <p>Bank / dompet digital: {{ $refund->bank_name }}</p>
        <p>Nama pemilik rekening: {{ $refund->account_name }}</p>
        <p>Nomor rekening: {{ $refund->account_number }}</p>
        <p>Diajukan: {{ $refund->requested_at->format('d M Y, H:i') }}</p>
        @if ($refund->admin_note)<p>Catatan admin: {{ $refund->admin_note }}</p>@endif
        @if ($refund->proof_path)
            <x-proof-preview :src="route('refunds.proof', $refund)" :name="basename($refund->proof_path)" :is-image="in_array(strtolower(pathinfo($refund->proof_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])" />
        @endif
    </section>
    @if ($refund->status === \App\Models\Refund::STATUS_REQUESTED)
        <section class="mt-5 bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-4">
            <form method="POST" action="{{ route('admin.refunds.update', $refund) }}">
                @csrf
                <button name="decision" value="approve" class="py-2.5 px-4 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark">Setujui pengembalian dana</button>
            </form>
            <form method="POST" action="{{ route('admin.refunds.update', $refund) }}" class="space-y-3">
                @csrf
                <label for="admin-note" class="block text-xs font-semibold">Alasan penolakan (wajib, maksimal 500 karakter)</label>
                <textarea id="admin-note" name="admin_note" required maxlength="500" class="w-full rounded-xl border-cream-300 text-sm">{{ old('admin_note') }}</textarea>
                <button name="decision" value="reject" class="py-2.5 px-4 rounded-xl text-xs font-semibold border border-red-200 text-red-600 hover:bg-red-50">Tolak pengembalian dana</button>
            </form>
        </section>
    @elseif ($refund->status === \App\Models\Refund::STATUS_APPROVED)
        <form method="POST" action="{{ route('admin.refunds.update', $refund) }}" enctype="multipart/form-data" class="mt-5 bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-4">
            @csrf
            <p class="text-sm">Transfer dana secara manual ke rekening di atas. Setelah berhasil, unggah bukti transfer di sini.</p>
            <label for="refund-proof" class="block text-xs font-semibold">Bukti transfer (JPG, JPEG, PNG, atau PDF; maksimal 5 MB)</label>
            <input id="refund-proof" type="file" name="proof_file" required accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-brown-700 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-cream-100">
            <button name="decision" value="complete" class="py-2.5 px-4 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark">Tandai sudah ditransfer</button>
        </form>
    @endif
</x-admin-layout>
