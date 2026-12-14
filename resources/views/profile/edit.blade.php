<x-app-layout>
    <x-slot name="title">Profil saya</x-slot>
    <x-slot name="header"><p class="eyebrow mb-2">KemahIn / Akun</p><h1 class="font-display text-3xl sm:text-4xl">Profil saya</h1><p class="muted mt-3">Rapikan data akun sebelum menyiapkan perjalanan berikutnya.</p></x-slot>
    <div class="page-shell space-y-6 py-8 sm:py-10">
        <div class="surface p-5 sm:p-8"><div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div></div>
        <div class="surface p-5 sm:p-8"><div class="max-w-xl">@include('profile.partials.update-password-form')</div></div>
        <div class="surface p-5 sm:p-8"><div class="max-w-xl">@include('profile.partials.delete-user-form')</div></div>
    </div>
</x-app-layout>
