@props(['message' => 'Belum ada data tersedia.'])

<div {{ $attributes->merge(['class' => 'px-4 py-10 text-center']) }}>
    <p class="text-sm text-ink-2">{{ $message }}</p>
    @isset($action)
        <div class="mt-3 flex justify-center">
            {{ $action }}
        </div>
    @endisset
</div>
