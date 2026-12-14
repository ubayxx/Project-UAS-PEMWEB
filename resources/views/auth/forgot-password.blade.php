<x-guest-layout>
    <p class="muted mb-5 text-sm leading-relaxed">Lupa kata sandi? Masukkan email akunmu. Kami akan kirim tautan untuk membuat kata sandi baru.</p>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email akun" type="email" :value="old('email')" required autofocus autocomplete="email" />
        <div class="flex flex-wrap items-center justify-between gap-3"><a href="{{ route('login') }}" class="text-link text-sm">Kembali masuk</a><x-primary-button>Kirim tautan reset</x-primary-button></div>
    </form>
</x-guest-layout>
