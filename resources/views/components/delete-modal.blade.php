@props(['name', 'action', 'title' => 'Hapus data ini?', 'description' => 'Data yang dihapus tidak bisa dipulihkan. Periksa dulu sebelum melanjutkan.'])
<x-modal :name="$name" :title="$title" maxWidth="md">
    <form action="{{ $action }}" method="POST" class="p-6 sm:p-8">
        @csrf @method('DELETE')
        <h2 class="font-display text-2xl">{{ $title }}</h2>
        <p class="muted mt-3 leading-relaxed">{{ $description }}</p>
        <div class="mt-7 flex flex-wrap justify-end gap-3">
            <button type="button" class="btn-secondary" @click="$dispatch('close')">Batal</button>
            <button type="submit" class="btn-danger">Ya, hapus</button>
        </div>
    </form>
</x-modal>
