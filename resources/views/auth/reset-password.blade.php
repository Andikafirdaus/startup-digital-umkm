<x-guest-layout>
    <x-slot name="panelTitle">Buat kata sandi baru</x-slot>
    <x-slot name="panelText">Pilih kata sandi yang mudah Anda ingat tapi sulit ditebak orang lain.</x-slot>
    <div class="space-y-5">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brown-900 sm:text-4xl">Atur ulang kata sandi</h1>
            <p class="mt-2 text-base leading-relaxed text-brown-600">Masukkan kata sandi baru untuk akun Anda.</p>
        </div>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-auth-field name="email" label="Email" type="email" :value="old('email', $request->email)" autocomplete="username" autofocus />
            <x-auth-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" />
            <x-auth-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" />
            <x-auth-button>Simpan kata sandi baru</x-auth-button>
        </form>
    </div>
</x-guest-layout>
