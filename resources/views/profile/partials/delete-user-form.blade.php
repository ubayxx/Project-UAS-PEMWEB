<section class="space-y-5">
    <header><h2 class="font-display text-2xl">Hapus akun</h2><p class="muted mt-2 text-sm leading-relaxed">Akun yang dihapus tidak bisa dipulihkan. Akun dengan riwayat penyewaan perlu tetap disimpan untuk pencatatan.</p></header>
    <x-danger-button type="button" x-data @click="$dispatch('open-modal', 'confirm-user-deletion')">Hapus akun saya</x-danger-button>
    <x-modal name="confirm-user-deletion" title="Konfirmasi hapus akun" :show="$errors->userDeletion->isNotEmpty()" maxWidth="md" focusable>
        <form method="POST" action="{{ route('profile.destroy') }}" class="p-6 sm:p-8">
            @csrf @method('DELETE')
            <h2 class="font-display text-2xl">Yakin mau hapus akun?</h2>
            <p class="muted mt-3 text-sm leading-relaxed">Setelah dihapus, akun ini tidak bisa dipakai lagi. Masukkan kata sandimu untuk mengonfirmasi.</p>
            <div class="mt-6"><x-input-label for="delete_account_password" value="Kata sandi" /><x-text-input id="delete_account_password" name="password" type="password" class="mt-2 w-full" required autocomplete="current-password" /><x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" /></div>
            <div class="mt-6 flex flex-wrap justify-end gap-3"><x-secondary-button @click="$dispatch('close')">Batal</x-secondary-button><x-danger-button>Ya, hapus akun</x-danger-button></div>
        </form>
    </x-modal>
</section>
