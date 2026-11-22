@props([
    'variant' => 'primary', // primary, secondary, danger, ghost
    'size'    => 'md',      // sm, md, lg
    'href'    => null,
])

@php
$base = 'inline-flex items-center justify-center font-medium rounded-xl transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2';

$variants = [
    'primary'   => 'bg-terracotta text-white hover:bg-terracotta-dark focus:ring-terracotta',
    'secondary' => 'bg-cream-200 text-brown border border-brown-200 hover:bg-cream-300 focus:ring-brown-300',
    'danger'    => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
    'ghost'     => 'text-terracotta hover:bg-terracotta-50 focus:ring-terracotta',
    'sage'      => 'bg-sage text-white hover:bg-sage-dark focus:ring-sage',
];

$sizes = [
    'sm' => 'px-3 py-1.5 text-xs gap-1.5',
    'md' => 'px-5 py-2.5 text-sm gap-2',
    'lg' => 'px-7 py-3.5 text-base gap-2',
];

$classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
