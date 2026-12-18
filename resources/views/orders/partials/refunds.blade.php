@if ($errors->any())
    <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
@endif
@foreach ($order->refunds()->latest('id')->get() as $refund)
    <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm space-y-2 text-sm">
        <h2 class="font-serif font-bold text-lg text-brown-900">Pengembalian dana</h2>
        <p class="font-semibold">{{ \App\Models\Refund::statusLabel($refund->status) }}</p>
        <p>Jumlah: Rp{{ number_format($refund->amount, 0, ',', '.') }}</p>
        <p>Alasan: {{ $refund->reason }}</p>
        <p>Tujuan: {{ $refund->bank_name }} — {{ $refund->account_number }} ({{ $refund->account_name }})</p>
        @if ($refund->admin_note)<p>Catatan admin: {{ $refund->admin_note }}</p>@endif
        @if ($refund->proof_path)
            <x-proof-preview :src="route('refunds.proof', $refund)" :name="basename($refund->proof_path)" :is-image="in_array(strtolower(pathinfo($refund->proof_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])" />
        @endif
    </section>
@endforeach
@if ($order->canRequestRefund())
    <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
        <h2 class="font-serif font-bold text-lg text-brown-900 mb-3">Ajukan pengembalian dana</h2>
        <p class="text-sm text-brown-600 mb-4">Jumlah pengembalian dana Rp{{ number_format($order->getTotal(), 0, ',', '.') }}. Admin akan meninjau pengajuan Anda. Dana tidak dikirim otomatis.</p>
        <form method="POST" action="{{ route('orders.refund', $order) }}" class="space-y-3">
            @csrf
            <label for="refund-reason" class="block text-xs font-semibold text-brown-700">Alasan (wajib, 10–500 karakter)</label>
            <textarea id="refund-reason" name="reason" required minlength="10" maxlength="500" rows="3" class="w-full py-2 px-3 rounded-xl border-cream-300 text-sm focus:border-terracotta">{{ old('reason') }}</textarea>
            <label for="refund-bank" class="block text-xs font-semibold text-brown-700">Nama bank atau dompet digital</label>
            <input id="refund-bank" name="bank_name" value="{{ old('bank_name') }}" required maxlength="100" class="w-full py-2 px-3 rounded-xl border-cream-300 text-sm focus:border-terracotta">
            <label for="refund-account-name" class="block text-xs font-semibold text-brown-700">Nama pemilik rekening</label>
            <input id="refund-account-name" name="account_name" value="{{ old('account_name') }}" required maxlength="120" class="w-full py-2 px-3 rounded-xl border-cream-300 text-sm focus:border-terracotta">
            <label for="refund-account-number" class="block text-xs font-semibold text-brown-700">Nomor rekening (5–30 angka, tanpa spasi)</label>
            <input id="refund-account-number" name="account_number" value="{{ old('account_number') }}" required inputmode="numeric" pattern="[0-9]{5,30}" minlength="5" maxlength="30" class="w-full py-2 px-3 rounded-xl border-cream-300 text-sm focus:border-terracotta">
            <button class="py-3 px-4 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">Ajukan pengembalian dana</button>
        </form>
    </section>
@endif
