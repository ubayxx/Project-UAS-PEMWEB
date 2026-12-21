<x-app-layout>
    <x-slot name="title">Beri ulasan</x-slot>
    <x-slot name="header">
        <p class="eyebrow mb-2">Penyewaan / {{ $rental->code }}</p>
        <h1 class="section-title">Bagaimana pengalamanmu?</h1>
        <p class="muted mt-2">Ulasanmu membantu penyewa lain memilih perlengkapan.</p>
    </x-slot>
    <div class="page-shell py-8 sm:py-10">
        <section class="surface mx-auto max-w-2xl p-5 sm:p-8">
            <p class="eyebrow">{{ $item->category->name }} · {{ $item->brand }}</p>
            <h2 class="mt-2 font-display text-2xl">{{ $item->name }}</h2>
            <p class="muted mt-2 text-sm">Penyewaan {{ $rental->code }} · {{ $rental->start_date->format('d M Y') }} – {{ $rental->end_date->format('d M Y') }}</p>

            <form method="POST" action="{{ route('item-reviews.store', [$rental, $item]) }}" class="mt-7 space-y-5">
                @csrf
                <x-field
                    name="rating"
                    label="Rating"
                    type="select"
                    :value="old('rating')"
                    :options="[5 => '5 — Sangat puas', 4 => '4 — Puas', 3 => '3 — Cukup', 2 => '2 — Kurang puas', 1 => '1 — Tidak puas']"
                    required
                />
                <x-field
                    name="comment"
                    label="Ceritakan pengalamanmu (opsional)"
                    type="textarea"
                    :value="old('comment')"
                    maxlength="1000"
                    hint="Maksimal 1.000 karakter. Hindari membagikan informasi pribadi."
                />
                <div class="flex flex-wrap gap-3">
                    <button class="btn-primary" type="submit">Kirim ulasan</button>
                    <a class="btn-secondary" href="{{ route('rentals.index') }}">Kembali ke penyewaan</a>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
