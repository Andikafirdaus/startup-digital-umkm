<x-mail::message>
<h1>Pesanan siap diproses #{{ $order->order_number }}</h1>
@foreach (explode("\n", $messageText) as $line)
<p>{{ $line }}</p>
@endforeach
<p>Mohon konfirmasi ke admin melalui WhatsApp toko bila pesanan siap.</p>
<x-mail::button :url="'https://wa.me/'.\App\Models\StoreSetting::whatsappNumber()">Hubungi admin lewat WhatsApp</x-mail::button>
</x-mail::message>
