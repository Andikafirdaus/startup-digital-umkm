@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'placeholder' => null, 'hint' => null, 'required' => true, 'autofocus' => false, 'textarea' => false, 'rows' => 3, 'id' => null])
@php($id = $id ?: $name)
@php($borderClass = $errors->has($name) ? 'border-red-400' : 'border-cream-300')
<div>
    <div class="mb-2 flex items-center justify-between"><label for="{{ $id }}" class="block text-sm font-bold text-brown-700">{{ $label }}</label>@if (isset($link))<div class="text-sm font-bold text-terracotta-dark hover:underline">{{ $link }}</div>@endif</div>
    @if ($type === 'password')
        <div x-data="{ show: false }" class="relative">
            <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" autocomplete="{{ $autocomplete }}" @required($required) @autofocus($autofocus) class="block w-full rounded-2xl border-2 {{ $borderClass }} bg-white px-4 py-3 pr-14 text-base text-brown-900 placeholder-brown-300 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
            <button type="button" x-on:click="show = !show" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="show.toString()" :title="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" class="absolute right-2 top-1/2 -translate-y-1/2 flex h-10 w-10 items-center justify-center rounded-xl text-brown-500 hover:bg-cream-100 hover:text-terracotta-dark focus:outline-none focus:ring-2 focus:ring-terracotta/30">
                <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg x-show="show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
            </button>
        </div>
    @elseif ($textarea)
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}" @required($required) @autofocus($autofocus) class="block w-full rounded-2xl border-2 {{ $borderClass }} bg-white px-4 py-3 text-base text-brown-900 placeholder-brown-300 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" autocomplete="{{ $autocomplete }}" placeholder="{{ $placeholder }}" @required($required) @autofocus($autofocus) class="block w-full rounded-2xl border-2 {{ $borderClass }} bg-white px-4 py-3 text-base text-brown-900 placeholder-brown-300 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
    @endif
    @if ($hint)<p class="mt-1.5 text-xs text-brown-500">{{ $hint }}</p>@endif
    @if ($errors->get($name))<ul class="mt-2 text-sm font-medium text-red-700">@foreach ($errors->get($name) as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
</div>