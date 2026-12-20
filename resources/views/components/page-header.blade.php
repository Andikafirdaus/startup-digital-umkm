@props(['eyebrow', 'title', 'subtitle' => null])

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-2">
    <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">{{ $eyebrow }}</p>
    <h1 class="mt-3 font-serif font-bold text-4xl sm:text-5xl text-brown-900">{{ $title }}</h1>
    @if ($subtitle)
        <p class="mt-3 max-w-2xl text-base text-brown-600">{{ $subtitle }}</p>
    @endif
</section>