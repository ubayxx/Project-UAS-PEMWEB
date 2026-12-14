@if (session('success') || session('error') || $errors->any())
    <div class="page-shell mt-5 space-y-3">
        @foreach (['success', 'error'] as $messageType)
            @if (session($messageType))
                <div x-data="{ visible: true }" x-show="visible" role="{{ $messageType === 'error' ? 'alert' : 'status' }}" class="flex items-start justify-between gap-3 rounded-md border p-4 {{ $messageType === 'error' ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200' : 'border-green-300 bg-green-50 text-green-900 dark:border-green-800 dark:bg-green-950/40 dark:text-green-200' }}">
                    <p class="py-2 text-sm">{{ session($messageType) }}</p>
                    <button type="button" @click="visible = false" aria-label="Tutup pesan" class="flex size-11 shrink-0 items-center justify-center rounded-md hover:bg-black/5 dark:hover:bg-white/5"><x-icon name="close" class="size-4" /></button>
                </div>
            @endif
        @endforeach
        @if ($errors->any())
            <div role="alert" class="rounded-md border border-red-300 bg-red-50 p-4 text-red-900 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200">
                <p class="font-semibold">Masih ada yang perlu dirapikan, kawan.</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm">@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>
            </div>
        @endif
    </div>
@endif
