@php
    $type = session()->has('error') ? 'error' : (session()->has('success') ? 'success' : null);
    $message = $type ? session($type) : null;
@endphp

@if ($message)
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4000)"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
        role="status"
        data-print-hide
        @class([
            'fixed top-16 right-4 z-50 w-[calc(100%-2rem)] max-w-sm rounded-lg border border-line bg-surface px-4 py-3 shadow-sm border-l-4',
            'border-l-success-text' => $type === 'success',
            'border-l-danger-text' => $type === 'error',
        ])
    >
        <div class="flex items-start justify-between gap-3">
            <p class="text-sm text-ink leading-5">{{ $message }}</p>
            <button
                type="button"
                @click="show = false"
                class="rounded p-0.5 text-ink-3 hover:bg-neutral-bg hover:text-ink cursor-pointer"
                aria-label="Tutup notifikasi"
            >
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>
    </div>
@endif
