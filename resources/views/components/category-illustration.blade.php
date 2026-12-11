@props(['categoryName' => ''])

@php
    $name = mb_strtolower($categoryName);
    $type = match (true) {
        str_contains($name, 'basah') => 'basah',
        str_contains($name, 'kering') => 'kering',
        str_contains($name, 'pasar') => 'pasar',
        default => 'default',
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative w-full aspect-[4/3] mx-auto mb-4 overflow-hidden rounded-xl group-hover:-translate-y-0.5 transition-transform']) }} aria-hidden="true">
    @if ($type === 'basah')
        {{-- Ilustrasi Kue Basah: Kue lapis & onde-onde di atas piring saji --}}
        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            <ellipse cx="32" cy="50" rx="22" ry="5" fill="#f4e3c7" stroke="#6b4423" stroke-width="2"/>
            <path d="M16 46c0-4 7.163-7 16-7s16 3 16 7" stroke="#6b4423" stroke-width="2" stroke-linecap="round"/>
            {{-- Kue Lapis --}}
            <rect x="18" y="25" width="20" height="5" rx="1.5" fill="#e57a52" stroke="#4e3019" stroke-width="1.8"/>
            <rect x="18" y="30" width="20" height="5" rx="1.5" fill="#fdfaf5" stroke="#4e3019" stroke-width="1.8"/>
            <rect x="18" y="35" width="20" height="5" rx="1.5" fill="#c05a2d" stroke="#4e3019" stroke-width="1.8"/>
            <rect x="18" y="40" width="20" height="5" rx="1.5" fill="#728f72" stroke="#4e3019" stroke-width="1.8"/>
            {{-- Klepon / Onde --}}
            <circle cx="44" cy="39" r="6" fill="#728f72" stroke="#4e3019" stroke-width="1.8"/>
            <circle cx="42.5" cy="37.5" r="1" fill="#fdfaf5"/>
            <circle cx="45.5" cy="38" r="0.8" fill="#fdfaf5"/>
            <circle cx="44" cy="40.5" r="0.9" fill="#fdfaf5"/>
            {{-- Daun Pandan --}}
            <path d="M23 24c1-5 5-8 9-9-1 4-3 7-7 9" fill="#a2b8a2" stroke="#4e3019" stroke-width="1.5" stroke-linejoin="round"/>
        </svg>
    @elseif ($type === 'kering')
        {{-- Ilustrasi Kue Kering: Toples kaca berisi nastar/kue kering --}}
        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            {{-- Tutup Toples --}}
            <rect x="20" y="10" width="24" height="6" rx="2.5" fill="#8b5e2f" stroke="#4e3019" stroke-width="2"/>
            <rect x="27" y="7" width="10" height="3.5" rx="1.5" fill="#6b4423" stroke="#4e3019" stroke-width="1.8"/>
            {{-- Badan Toples --}}
            <rect x="16" y="18" width="32" height="36" rx="8" fill="#fdfaf5" stroke="#4e3019" stroke-width="2"/>
            <path d="M18 22h28" stroke="#e8ccaa" stroke-width="1.5" stroke-linecap="round"/>
            {{-- Isi Kue Nastar / Kering --}}
            <circle cx="26" cy="44" r="5" fill="#e0b577" stroke="#4e3019" stroke-width="1.6"/>
            <circle cx="38" cy="44" r="5" fill="#e57a52" stroke="#4e3019" stroke-width="1.6"/>
            <circle cx="32" cy="35" r="5" fill="#e0b577" stroke="#4e3019" stroke-width="1.6"/>
            <circle cx="25" cy="34" r="4.2" fill="#c05a2d" stroke="#4e3019" stroke-width="1.6"/>
            <circle cx="39" cy="34" r="4.2" fill="#e0b577" stroke="#4e3019" stroke-width="1.6"/>
            <circle cx="32" cy="26.5" r="4" fill="#e57a52" stroke="#4e3019" stroke-width="1.6"/>
            {{-- Kilau Kaca --}}
            <path d="M21 25v18" stroke="#ffffff" stroke-width="2" stroke-linecap="round" opacity="0.8"/>
        </svg>
    @elseif ($type === 'pasar')
        {{-- Ilustrasi Jajanan Pasar: Tampah bambu + daun pisang + jajanan --}}
        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            {{-- Tampah Anyaman --}}
            <ellipse cx="32" cy="44" rx="23" ry="9" fill="#ebcf9f" stroke="#6b4423" stroke-width="2"/>
            <ellipse cx="32" cy="42.5" rx="19" ry="6.5" fill="#f4e3c7" stroke="#8b5e2f" stroke-width="1.5"/>
            {{-- Alas Daun Pisang --}}
            <path d="M16 41c4-4 10-5 16-5s12 1 16 5c-4 3-10 4-16 4s-12-1-16-4z" fill="#728f72" stroke="#4e3019" stroke-width="1.6"/>
            {{-- Aneka Jajanan --}}
            <path d="M20 39l5-10 6 10H20z" fill="#e57a52" stroke="#4e3019" stroke-width="1.8" stroke-linejoin="round"/>
            <ellipse cx="35" cy="35" rx="6" ry="4.5" fill="#fdfaf5" stroke="#4e3019" stroke-width="1.8"/>
            <circle cx="35" cy="34" r="2" fill="#c05a2d"/>
            <circle cx="44" cy="37" r="4.5" fill="#e0b577" stroke="#4e3019" stroke-width="1.8"/>
            <path d="M26 24c1-2 3-3 5-3" stroke="#728f72" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
    @else
        {{-- Ilustrasi Default: Toples Lokal --}}
        <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
            <rect x="20" y="12" width="24" height="6" rx="2.5" fill="#6b4423" stroke="#4e3019" stroke-width="2"/>
            <rect x="17" y="20" width="30" height="32" rx="7" fill="#fbe5db" stroke="#4e3019" stroke-width="2"/>
            <circle cx="32" cy="36" r="7" fill="#c05a2d" stroke="#4e3019" stroke-width="1.8"/>
        </svg>
    @endif
</div>
