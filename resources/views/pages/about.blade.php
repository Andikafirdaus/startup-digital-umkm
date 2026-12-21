<x-public-layout>
    <x-slot name="title">Tentang Toples Lokal</x-slot>

    <x-page-header eyebrow="KISAH KAMI" title="Tentang Toples Lokal" />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-10 space-y-10">
        <p class="max-w-3xl text-base leading-relaxed text-brown-700">Toples Lokal adalah platform marketplace kudapan tradisional UMKM wilayah Kecamatan Pontang dan sekitarnya. Kami menghimpun kudapan rumahan seperti nastar, getas, rengginang, rempeyek, dan keropok agar mudah dipesan secara digital tanpa menghilangkan cita rasa aslinya.</p>

        <ul class="grid gap-4 md:grid-cols-3" aria-label="Nilai Toples Lokal">
            <li class="rounded-[22px] bg-cream-200 p-6 sm:p-7">
                <h2 class="font-serif text-xl font-bold text-brown-900">Dari dapur tetangga</h2>
                <p class="mt-2 leading-relaxed text-brown-700">Kudapan di katalog dibuat oleh UMKM di sekitar kita.</p>
            </li>
            <li class="rounded-[22px] bg-sage-100 p-6 sm:p-7">
                <h2 class="font-serif text-xl font-bold text-brown-900">Jelas pembuatnya</h2>
                <p class="mt-2 leading-relaxed text-brown-700">Anda bisa melihat UMKM yang membuat kudapan pilihan Anda.</p>
            </li>
            <li class="rounded-[22px] bg-terracotta-100 p-6 sm:p-7">
                <h2 class="font-serif text-xl font-bold text-brown-900">Mudah dipesan</h2>
                <p class="mt-2 leading-relaxed text-brown-700">Pesan lewat katalog digital dan tetap nikmati cita rasa asli kudapan rumahan.</p>
            </li>
        </ul>

        <section class="rounded-[22px] bg-terracotta-dark p-8 sm:p-12">
            <h2 class="font-serif text-3xl font-bold text-cream-50">Temukan kudapan lokal atau kenalkan buatan Anda</h2>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('products.index') }}" class="rounded-2xl bg-cream-50 px-7 py-3.5 text-center font-bold text-brown-900 hover:bg-cream-100">Lihat katalog</a>
                <a href="{{ route('sell-with-us') }}" class="rounded-2xl border-2 border-cream-50 px-7 py-3.5 text-center font-bold text-cream-50 hover:bg-cream-50 hover:text-brown-900">Jual produkmu</a>
            </div>
        </section>
    </div>
</x-public-layout>
