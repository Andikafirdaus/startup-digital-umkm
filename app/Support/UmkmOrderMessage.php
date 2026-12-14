<?php

namespace App\Support;

use App\Models\Order;

class UmkmOrderMessage
{
    public static function make(Order $order): string
    {
        $order->loadMissing('items');
        $rupiah = fn (int $amount) => 'Rp'.number_format($amount, 0, ',', '.');
        $baseTotal = $order->items->sum(fn ($item) => $item->base_price * $item->quantity);
        $sellingTotal = $order->items->sum(fn ($item) => $item->price * $item->quantity);
        $lines = ['Halo, berikut pesanan Toples Lokal #'.$order->order_number.'.', 'Rincian kudapan:'];
        foreach ($order->items as $item) {
            $lines[] = '- '.$item->product_name.' × '.$item->quantity;
        }
        $lines[] = 'Metode: '.($order->isDelivery() ? 'Kirim ke pembeli' : 'Ambil sendiri di UMKM');
        $lines[] = 'Nama penerima: '.$order->recipient_name;
        $lines[] = 'No. HP penerima: '.$order->recipient_phone;
        if ($order->isDelivery()) {
            $lines[] = 'Alamat pengiriman: '.$order->delivery_address;
            $lines[] = 'Catatan pembeli: '.($order->notes ?: 'Tidak ada');
        }
        if ($order->isCod()) {
            $lines[] = 'Pembayaran COD: TAGIH tunai ke pembeli sebesar '.$rupiah($order->getTotal()).'; setor selisih mark-up '.$rupiah(max(0, $sellingTotal - $baseTotal)).' ke admin (tidak termasuk ongkir).';
        } else {
            $lines[] = 'Pembayaran transfer: sudah dibayar ke admin.';
        }
        $lines[] = 'Bagian UMKM yang diterima (harga UMKM × jumlah): '.$rupiah($baseTotal).'.';
        $lines[] = 'Ongkir pesanan: '.$rupiah($order->shipping_cost).'.';
        $lines[] = 'Mohon balas bila pesanan siap dan kabari saat sudah dikirim/diambil.';
        $lines[] = 'Terima kasih.';

        return implode("\n", $lines);
    }
}
