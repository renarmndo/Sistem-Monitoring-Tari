@props(['label' => 'Menu aksi'])

<div
    x-data="{
        open: false,
        top: 0,
        left: 0,
        toggle(event) {
            if (this.open) {
                this.open = false;
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const menuWidth = 176;
            const spaceBelow = window.innerHeight - rect.bottom;
            this.left = Math.max(12, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 12));
            this.top = spaceBelow < 180 ? Math.max(12, rect.top - 150) : rect.bottom + 4;
            this.open = true;
        }
    }"
    x-on:keydown.escape.window="open = false"
    x-on:scroll.window="open = false"
    x-on:resize.window="open = false"
    class="inline-block text-left"
>
    <button
        type="button"
        @click.stop="toggle($event)"
        class="inline-flex h-8 w-8 items-center justify-center rounded-md text-ink-2 transition-colors hover:bg-neutral-bg hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand/30 cursor-pointer"
        aria-label="{{ $label }}"
        :aria-expanded="open"
    >
        <x-icon name="more-vertical" class="w-4 h-4" />
    </button>

    <template x-teleport="body">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            @click.outside="open = false"
            @click="open = false"
            x-cloak
            :style="`top: ${top}px; left: ${left}px;`"
            class="fixed z-50 w-44 rounded-lg border border-line bg-surface p-1 shadow-md"
            role="menu"
        >
            {{ $slot }}
        </div>
    </template>
</div>
