<x-guest-layout>
    <p class="muted mb-5 text-sm leading-relaxed">Akunmu sudah terdaftar. Cek kotak masuk dan klik tautan verifikasi email sebelum melanjutkan. Belum masuk? Kamu bisa kirim ulang di bawah ini.</p>
    @if (session('status') === 'verification-link-sent') <p role="status" class="mb-5 text-sm text-green-800 dark:text-green-200">Tautan baru sudah dikirim. Cek kotak masuk atau folder spam, ya.</p> @endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">@csrf <x-primary-button>Kirim ulang verifikasi</x-primary-button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit" class="text-link text-sm">Keluar</button></form>
    </div>
</x-guest-layout>
