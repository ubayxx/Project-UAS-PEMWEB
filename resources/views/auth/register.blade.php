<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-field name="name" label="Nama lengkap" :value="old('name')" required autofocus autocomplete="name" />
        <x-field name="username" label="Username" :value="old('username')" required autocomplete="username" hint="Gunakan huruf kecil, angka, tanda hubung (-), atau garis bawah (_); tanpa #." />
        <x-field name="email" label="Email" type="email" :value="old('email')" required autocomplete="email" />
        <x-field name="phone" label="Nomor telepon" type="tel" :value="old('phone')" required autocomplete="tel" />
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="new-password" hint="Gunakan sedikitnya 8 karakter." />
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] pt-4"><a class="text-link text-sm" href="{{ route('login') }}">Sudah punya akun? Masuk</a><x-primary-button>Daftar akun</x-primary-button></div>
    </form>
</x-guest-layout>
