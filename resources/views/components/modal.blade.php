@props([
    'name',
    'title',
    'maxWidth' => 'lg',
    'show' => false,
    'closeable' => true,
])

@php
    $widths = [
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
    ];

    $maxWidthClass = $widths[$maxWidth] ?? $widths['lg'];
@endphp

<div
    x-data="{
        open: @js((bool) $show),
        modalName: @js($name),
        closeable: @js((bool) $closeable),
        close() {
            if (this.closeable) {
                this.open = false;
            }
        }
    }"
    x-on:open-modal.window="if ($event.detail === modalName || ($event.detail && $event.detail.name === modalName)) { open = true; }"
    x-on:close-modal.window="if (!$event.detail || $event.detail === modalName) { open = false; }"
    x-on:keydown.escape.window="if (open) close()"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-title-{{ $name }}"
    data-print-hide
>
    <div
        x-show="open"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="close()"
        class="fixed inset-0 bg-zinc-900/45"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="relative z-10 w-full {{ $maxWidthClass }} overflow-hidden rounded-lg border border-line bg-surface shadow-lg"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <h2 id="modal-title-{{ $name }}" class="text-base font-semibold text-ink">{{ $title }}</h2>

            @if ($closeable)
                <button
                    type="button"
                    @click="close()"
                    class="rounded-md p-1 text-ink-3 hover:bg-neutral-bg hover:text-ink cursor-pointer"
                    aria-label="Tutup"
                >
                    <x-icon name="x" class="w-4 h-4" />
                </button>
            @endif
        </div>

        <div class="max-h-[70vh] overflow-y-auto px-5 py-4 text-sm text-ink">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-line bg-[#FAFAFA] px-5 py-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
