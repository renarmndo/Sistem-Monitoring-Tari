@props([
    'name',
    'title',
    'message',
    'action',
    'method' => 'DELETE',
    'confirmLabel' => 'Hapus',
    'confirmVariant' => 'danger',
])

@php
    $httpMethod = strtoupper($method);
    $formMethod = in_array($httpMethod, ['GET', 'POST'], true) ? $httpMethod : 'POST';
@endphp

<div
    x-data="{
        open: false,
        modalName: @js($name),
        submitting: false,
        focusCancel() {
            this.$nextTick(() => this.$refs.cancelBtn?.focus());
        }
    }"
    x-on:open-modal.window="if ($event.detail === modalName) { open = true; focusCancel(); }"
    x-on:close-modal.window="if (!$event.detail || $event.detail === modalName) { open = false; }"
    x-on:keydown.escape.window="if (open && !submitting) open = false"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-title-{{ $name }}"
    data-print-hide
>
    <div
        x-show="open"
        @click="if (!submitting) open = false"
        class="fixed inset-0 bg-zinc-900/45"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        class="relative z-10 w-full max-w-md overflow-hidden rounded-lg border border-line bg-surface shadow-lg"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <h2 id="confirm-title-{{ $name }}" class="text-base font-semibold text-ink">{{ $title }}</h2>
            <button
                type="button"
                @click="if (!submitting) open = false"
                class="rounded-md p-1 text-ink-3 hover:bg-neutral-bg hover:text-ink cursor-pointer"
                aria-label="Tutup"
            >
                <x-icon name="x" class="w-4 h-4" />
            </button>
        </div>

        <form method="{{ $formMethod }}" action="{{ $action }}" @submit="submitting = true">
            @if ($formMethod !== 'GET')
                @csrf
            @endif
            @if (! in_array($httpMethod, ['GET', 'POST'], true))
                @method($httpMethod)
            @endif

            <div class="px-5 py-4 text-sm text-ink-2 leading-5">
                <p>{{ $message }}</p>
                {{ $slot }}
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line bg-[#FAFAFA] px-5 py-3">
                <x-button type="button" variant="secondary" x-ref="cancelBtn" @click="open = false" x-bind:disabled="submitting">
                    Batal
                </x-button>
                <x-button type="submit" :variant="$confirmVariant" x-bind:disabled="submitting">
                    <span x-show="!submitting">{{ $confirmLabel }}</span>
                    <span x-show="submitting" x-cloak>Memproses...</span>
                </x-button>
            </div>
        </form>
    </div>
</div>
