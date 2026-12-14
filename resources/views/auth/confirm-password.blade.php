<x-guest-layout>
    <p class="muted mb-5 text-sm leading-relaxed">Sebelum lanjut, masukkan kata sandimu sekali lagi untuk memastikan ini benar kamu.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" />
        <div class="flex justify-end"><x-primary-button>Konfirmasi</x-primary-button></div>
    </form>
</x-guest-layout>
