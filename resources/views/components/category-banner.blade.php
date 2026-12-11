@props(['categoryName' => ''])

@php
    $name = mb_strtolower($categoryName);
    $image = match (true) {
        str_contains($name, 'basah') => 'category-basah.svg',
        str_contains($name, 'kering') => 'category-kering.svg',
        str_contains($name, 'pasar') => 'category-pasar.svg',
        default => 'category-default.svg',
    };
@endphp

<div class="w-full aspect-[16/10] overflow-hidden bg-cream-100">
    <img src="{{ asset('images/categories/' . $image) }}" alt="" aria-hidden="true" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
</div>
