@props([
    'variant' => 'stock', // stock, preorder, inactive, bestseller, recommended
])

@php
$styles = match($variant) {
    'preorder'    => 'bg-terracotta-100 text-terracotta-700 border border-terracotta-200',
    'inactive'    => 'bg-gray-100 text-gray-500 border border-gray-200',
    'bestseller'  => 'bg-brown-100 text-brown-700 border border-brown-200',
    'recommended' => 'bg-sage-100 text-sage-700 border border-sage-200',
    default       => 'bg-cream-200 text-brown-700 border border-cream-300', // stock
};
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium $styles"]) }}>
    {{ $slot }}
</span>
