@props(['src', 'name', 'isImage' => false])

@if ($isImage)
    <div x-data="{ open: false }" x-effect="document.body.classList.toggle('overflow-hidden', open)" @keydown.escape.window="open = false" class="mt-2">
        <button type="button" @click="open = true; $nextTick(() => $refs.close.focus())" aria-label="Perbesar bukti pembayaran" class="block rounded-xl focus:ring-2 focus:ring-terracotta">
            <img src="{{ $src }}" alt="Bukti pembayaran: {{ $name }}" class="max-h-48 w-auto max-w-full rounded-xl border border-cream-200 object-contain">
        </button>
        <a href="{{ $src }}" target="_blank" rel="noopener noreferrer" class="inline-block mt-2 text-xs text-terracotta hover:underline">Buka di tab baru</a>
        <template x-teleport="body">
            <div x-show="open" x-cloak @click.self="open = false" class="fixed inset-0 z-[100] bg-black/80 flex items-center justify-center p-5" role="dialog" aria-modal="true" aria-label="Pratinjau bukti pembayaran">
                <button type="button" x-ref="close" @click="open = false" aria-label="Tutup pratinjau" class="absolute top-4 right-4 rounded-full bg-white text-brown-900 w-10 h-10 text-xl">✕</button>
                <img src="{{ $src }}" alt="Bukti pembayaran: {{ $name }}" class="max-h-[90vh] max-w-[95vw] object-contain">
            </div>
        </template>
    </div>
@else
    <a href="{{ $src }}" target="_blank" rel="noopener noreferrer" class="inline-block mt-1 text-xs text-terracotta font-semibold hover:underline">Buka file bukti ({{ $name }})</a>
@endif
