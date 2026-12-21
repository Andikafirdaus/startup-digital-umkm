<section>
    <header>
        <h2 class="font-serif font-bold text-2xl text-brown-900">Data akun</h2>
        <p class="mt-2 text-brown-600">Data ini dipakai untuk mengisi checkout dan menghubungi Anda soal pesanan.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 max-w-xl space-y-6">
        @csrf
        @method('patch')

        <x-auth-field name="name" label="Nama lengkap" :value="$user->name" autofocus autocomplete="name" />

        <div>
            <x-auth-field name="email" label="Email" type="email" :value="$user->email" autocomplete="username" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-2xl bg-cream-100 p-4 text-sm text-brown-800">
                    <p>
                        Alamat email Anda belum diverifikasi.
                        <button form="send-verification" class="font-bold text-terracotta-dark underline">Kirim ulang email verifikasi.</button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-semibold text-sage-800">Tautan verifikasi baru sudah dikirim ke email Anda.</p>
                    @endif
                </div>
            @endif
        </div>

        <x-auth-field name="phone" label="No. WhatsApp aktif" type="tel" :value="$user->phone" :required="false" placeholder="Contoh: 081234567890" autocomplete="tel" />
        <x-auth-field name="address" label="Alamat lengkap" :value="$user->address" :required="false" textarea :rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, patokan" />

        <div class="space-y-3">
            <x-auth-button>Simpan perubahan</x-auth-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm font-semibold text-sage-800"
                >Perubahan berhasil disimpan.</p>
            @endif
        </div>
    </form>
</section>
