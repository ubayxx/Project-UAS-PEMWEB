<section>
    <header><h2 class="font-display text-2xl">Data diri</h2><p class="muted mt-2 text-sm">Perbarui nama dan email yang terhubung ke akunmu.</p></header>
    <form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>
    <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf @method('PATCH')
        <x-field name="name" label="Nama lengkap" :value="old('name', $user->name)" required autocomplete="name" />
        <x-field name="email" label="Email" type="email" :value="old('email', $user->email)" required autocomplete="email" />
        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="text-sm"><p class="muted">Alamat email ini belum diverifikasi.</p><button form="send-verification" class="text-link">Kirim ulang email verifikasi</button>@if (session('status') === 'verification-link-sent') <p class="text-green-800 dark:text-green-200">Tautan verifikasi baru sudah dikirim ke emailmu.</p> @endif</div>
        @endif
        <div class="flex items-center gap-4"><x-primary-button>Simpan profil</x-primary-button>@if (session('status') === 'profile-updated') <p role="status" class="muted text-sm">Profil sudah dirapikan.</p> @endif</div>
    </form>
</section>
