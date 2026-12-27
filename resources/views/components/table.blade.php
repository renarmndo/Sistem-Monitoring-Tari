@props(['compact' => false])

<div {{ $attributes->merge(['class' => 'bg-surface border border-line rounded-lg overflow-hidden']) }}>
    @isset($toolbar)
        <div class="border-b border-line bg-[#FCFCFD] px-4 py-3" data-print-hide>
            {{ $toolbar }}
        </div>
    @endisset

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-line text-left">
            @isset($head)
                <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                    {{ $head }}
                </thead>
            @endisset

            <tbody class="divide-y divide-line bg-surface text-sm text-ink">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="border-t border-line bg-[#FCFCFD] px-4 py-3" data-print-hide>
            {{ $footer }}
        </div>
    @endisset
</div>
