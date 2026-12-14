@php
    $accountPage = match (request()->route()?->getName()) {
        'register' => ['Daftar', 'Ikut berangkat, yuk.'],
        'login' => ['Masuk', 'Selamat datang lagi.'],
        'password.request' => ['Lupa kata sandi', 'Biar bisa masuk lagi.'],
        'password.reset' => ['Reset kata sandi', 'Buat kata sandi baru.'],
        'password.confirm' => ['Konfirmasi kata sandi', 'Pastikan ini benar kamu.'],
        'verification.notice' => ['Verifikasi email', 'Cek kotak masukmu.'],
        default => ['Akun', 'Urus akunmu di sini.'],
    };
@endphp
<x-app-layout>
    <x-slot name="title">{{ $accountPage[0] }}</x-slot>
    <div class="page-shell grid gap-8 py-10 sm:py-16 lg:grid-cols-2 lg:items-center lg:gap-20">
        <section class="hidden lg:block">
            <p class="eyebrow mb-5">Bekal perjalanan berikutnya</p>
            <p class="font-display text-5xl leading-tight">Gunungnya sudah memanggil.<br>Perlengkapannya di sini.</p>
            <p class="muted mt-6 max-w-md text-lg">Simpan rencana sewa dan urus perlengkapanmu dalam satu tempat. Sisanya, tinggal ajak teman jalan.</p>
            <img src="{{ asset('images/camp-hero.jpg') }}" alt="Tenda di tengah alam untuk perjalanan berkemah" width="900" height="600" class="mt-8 aspect-[3/2] w-full max-w-lg rounded-md object-cover" loading="lazy">
        </section>
        <section class="surface mx-auto w-full max-w-lg p-6 sm:p-8">
            <div class="mb-7 border-b border-[var(--line)] pb-6">
                <p class="eyebrow mb-2">KemahIn / Akun</p>
                <h1 class="font-display text-3xl">{{ $accountPage[1] }}</h1>
                <p class="muted mt-3 text-sm">Sewa gampang, kemah tenang.</p>
            </div>
            {{ $slot }}
            @if (request()->routeIs('login'))
                <p class="muted mt-6 border-t border-[var(--line)] pt-5 text-sm">Belum punya akun? <a href="{{ route('register') }}" class="text-link">Daftar dulu</a></p>
            @endif
        </section>
    </div>
</x-app-layout>
