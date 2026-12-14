<x-guest-layout>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Email akun" type="email" :value="old('email', $request->email)" required autofocus autocomplete="email" />
        <x-field name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" required autocomplete="new-password" />
        <div class="flex justify-end"><x-primary-button>Simpan kata sandi</x-primary-button></div>
    </form>
</x-guest-layout>
