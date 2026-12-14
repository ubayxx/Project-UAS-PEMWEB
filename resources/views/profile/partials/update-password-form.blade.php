<section>
    <header><h2 class="font-display text-2xl">Ganti kata sandi</h2><p class="muted mt-2 text-sm">Pakai kata sandi yang panjang dan berbeda dari akunmu yang lain.</p></header>
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf @method('PUT')
        <div><x-input-label for="update_password_current_password" value="Kata sandi sekarang" /><x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-2 w-full" autocomplete="current-password" required /><x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" /></div>
        <div><x-input-label for="update_password_password" value="Kata sandi baru" /><x-text-input id="update_password_password" name="password" type="password" class="mt-2 w-full" autocomplete="new-password" required /><x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" /></div>
        <div><x-input-label for="update_password_password_confirmation" value="Ulangi kata sandi baru" /><x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-2 w-full" autocomplete="new-password" required /><x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" /></div>
        <div class="flex items-center gap-4"><x-primary-button>Simpan kata sandi</x-primary-button>@if (session('status') === 'password-updated') <p role="status" class="muted text-sm">Kata sandi sudah diganti.</p> @endif</div>
    </form>
</section>
