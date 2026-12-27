@php
    $exportUrl = route('admin.reports.export', array_merge(
        ['tab' => $activeTab],
        request()->only(['period', 'category_id', 'dance_class_id'])
    ));
    $academyName = $academySettings['academy_name'] ?? config('app.name', 'Akademi Tari');
    $selectedCategoryName = request()->filled('category_id') ? ($categories[request('category_id')] ?? null) : null;
    $selectedClassName = request()->filled('dance_class_id') ? ($classes[request('dance_class_id')] ?? null) : null;
@endphp

<x-layouts.app
    title="Laporan"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Laporan'],
    ]"
>
    {{-- Print-Only Header --}}
    <div class="hidden print:block mb-6 border-b border-line pb-4">
        <p class="text-sm font-semibold text-ink">{{ $academyName }}</p>
        <h1 class="mt-1 text-xl font-semibold text-ink">{{ $report['title'] }}</h1>
        <p class="mt-1 text-xs text-ink-2">
            Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB
            @if (request()->filled('period'))
                &middot; Periode: {{ request('period') }}
            @endif
            @if ($selectedCategoryName)
                &middot; Kategori: {{ $selectedCategoryName }}
            @endif
            @if ($selectedClassName)
                &middot; Kelas: {{ $selectedClassName }}
            @endif
        </p>
    </div>

    <x-page-header
        title="Laporan Rekapitulasi"
        description="Rekap data siswa, guru, kelas, jadwal pembelajaran, dan nilai evaluasi."
        data-print-hide
    >
        <x-slot:actions>
            <x-button variant="secondary" onclick="window.print()">Cetak</x-button>
            <x-button :href="$exportUrl" variant="primary">Export CSV</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- 5 Report Tabs --}}
    <div class="mb-4 flex flex-wrap items-center gap-1.5" data-print-hide>
        @foreach ($tabs as $tabKey => $tabLabel)
            @php
                $isActive = $activeTab === $tabKey;
                $tabUrl = route('admin.reports.index', array_merge(
                    request()->only(['period', 'category_id', 'dance_class_id']),
                    ['tab' => $tabKey]
                ));
            @endphp
            <a
                href="{{ $tabUrl }}"
                @class([
                    'inline-flex h-9 items-center rounded-md border px-3.5 text-sm font-medium transition-colors',
                    'border-brand bg-brand-tint text-brand' => $isActive,
                    'border-line bg-surface text-ink-2 hover:bg-neutral-bg hover:text-ink' => ! $isActive,
                ])
            >
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    <x-table>
        @if ($activeTab !== 'teachers')
            <x-slot:toolbar>
                <x-filter-bar :action="route('admin.reports.index')" :hide-search="true" :show-per-page="false" :preserve="['tab']">
                    @if (in_array($activeTab, ['schedules', 'assessments'], true))
                        <select name="period" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            <option value="">Semua periode</option>
                            @foreach ($periods as $periodOption)
                                <option value="{{ $periodOption }}" @selected(request('period') === $periodOption)>{{ $periodOption }}</option>
                            @endforeach
                        </select>
                    @endif

                    <select name="category_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>

                    <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('dance_class_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>
        @endif

        @if (empty($report['rows']))
            <tr>
                <td colspan="{{ count($report['headers']) + 1 }}">
                    <x-empty-state message="Tidak ada data laporan untuk filter yang dipilih." />
                </td>
            </tr>
        @else
            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5 w-12">No</th>
                    @foreach ($report['headers'] as $header)
                        <th class="px-4 py-2.5 whitespace-nowrap">{{ $header }}</th>
                    @endforeach
                </tr>
            </x-slot:head>

            @foreach ($report['rows'] as $row)
                <tr class="hover:bg-[#FAFAFA]">
                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                    @foreach ($row as $cell)
                        <td class="px-4 py-3 text-ink-2 tabular-nums {{ $loop->first ? 'font-medium text-ink' : '' }}">
                            {{ $cell }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
        @endif

        <x-slot:footer>
            <p class="text-xs text-ink-2 tabular-nums">
                Total <span class="font-medium text-ink">{{ count($report['rows']) }}</span> baris pada {{ $report['title'] }}.
            </p>
        </x-slot:footer>
    </x-table>
</x-layouts.app>
