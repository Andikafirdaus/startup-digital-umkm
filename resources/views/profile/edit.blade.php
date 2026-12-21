<x-public-layout>
    <x-slot name="title">Profil Anda</x-slot>
    <x-page-header eyebrow="AKUN SAYA" title="Profil Anda" subtitle="Atur data diri dan keamanan akun Anda di sini." />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid gap-6 lg:grid-cols-3 items-start">
        <aside class="lg:col-span-1 lg:sticky top-28 rounded-3xl bg-white border border-cream-200 p-6">
            <div class="flex items-center gap-4">
                <span aria-hidden="true" class="flex shrink-0 items-center justify-center w-14 h-14 rounded-full bg-terracotta-dark text-white text-xl font-bold">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0 break-words">
                    <p class="font-serif font-bold text-xl text-brown-900">{{ $user->name }}</p>
                    <p class="text-sm text-brown-600">{{ $user->email }}</p>
                </div>
            </div>
            <nav aria-label="Menu akun" class="mt-6 space-y-2 border-t border-cream-200 pt-4 text-sm font-bold text-brown-700 [&_a]:block [&_a]:rounded-xl [&_a]:px-3 [&_a]:py-2 hover:[&_a]:bg-cream-50">
                <a href="#data-akun">Data akun</a>
                <a href="#kata-sandi">Ganti kata sandi</a>
                <a href="{{ route('orders.index') }}">Pesanan saya</a>
                <a href="{{ route('cart.index') }}">Keranjang</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-cream-200 pt-4">
                @csrf
                <button type="submit" class="px-3 py-2 text-red-700 font-bold hover:underline">Keluar</button>
            </form>
        </aside>

        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div id="data-akun" class="scroll-mt-28 rounded-3xl bg-white border border-cream-200 p-6 sm:p-8">
                @include('profile.partials.update-profile-information-form')
            </div>
            <div id="kata-sandi" class="scroll-mt-28 rounded-3xl bg-white border border-cream-200 p-6 sm:p-8">
                @include('profile.partials.update-password-form')
            </div>
            <div class="rounded-3xl bg-red-50 border border-red-200 p-6 sm:p-8">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-public-layout>
