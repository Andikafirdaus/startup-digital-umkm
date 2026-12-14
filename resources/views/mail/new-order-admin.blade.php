<x-mail::message>
<h1>Pesanan baru #{{ $order->order_number }}</h1>
<p>UMKM: {{ $order->umkm?->name ?? 'UMKM tidak tersedia' }}</p>
<p>Nama pembeli: {{ $order->user?->name }}</p>
<p>Nama penerima: {{ $order->recipient_name }}</p>
<p>No. HP pembeli/penerima: {{ $order->recipient_phone }}</p>
<ul>
@foreach ($order->items as $item)
<li>{{ $item->product_name }} × {{ $item->quantity }}</li>
@endforeach
</ul>
<p>Metode kirim: {{ $order->isDelivery() ? 'Delivery (kirim ke pembeli)' : 'Pickup (ambil sendiri)' }}</p>
<p>Metode bayar: {{ $order->isCod() ? 'COD (bayar di tempat)' : 'Transfer / QRIS' }}</p>
<p>Total (harga jual + ongkir): Rp{{ number_format($order->getTotal(), 0, ',', '.') }}</p>
@if ($order->isCod())
<p>Perlu dikonfirmasi admin</p>
@endif
<x-mail::button :url="route('admin.orders.show', $order)">Lihat pesanan</x-mail::button>
</x-mail::message>
