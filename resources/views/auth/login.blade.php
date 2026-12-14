<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="login" label="Username atau email" :value="old('login')" required autofocus autocomplete="username" />
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" />
        <label for="remember_me" class="flex min-h-11 items-center gap-3 text-sm"><input id="remember_me" type="checkbox" class="size-5 rounded-sm border-[var(--line)] text-forest focus:ring-forest" name="remember"><span>Ingat saya di perangkat ini</span></label>
        <div class="flex flex-wrap items-center justify-between gap-3">
            @if (Route::has('password.request')) <a class="text-link text-sm" href="{{ route('password.request') }}">Lupa kata sandi?</a> @endif
            <x-primary-button>Masuk</x-primary-button>
        </div>
    </form>
</x-guest-layout>
