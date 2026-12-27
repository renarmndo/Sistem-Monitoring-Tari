@php
    $chartWidth = 560;
    $chartHeight = 172;
    $padX = 34;
    $padTop = 16;
    $padBottom = 26;
    $plotW = $chartWidth - ($padX * 2);
    $plotH = $chartHeight - $padTop - $padBottom;

    $trendCount = count($scoreTrend);
    $points = [];
    foreach ($scoreTrend as $idx => $item) {
        $x = $trendCount > 1
            ? $padX + ($idx * ($plotW / ($trendCount - 1)))
            : $padX + ($plotW / 2);
        $y = $padTop + ((100 - min(100, max(0, $item['score']))) / 100) * $plotH;
        $points[] = array_merge($item, [
            'x' => round($x, 1),
            'y' => round($y, 1),
        ]);
    }

    $polylinePoints = collect($points)->map(fn (array $p): string => "{$p['x']},{$p['y']}")->implode(' ');
    $areaPoints = $trendCount > 0
        ? $points[0]['x'].','.($padTop + $plotH).' '.$polylinePoints.' '.$points[$trendCount - 1]['x'].','.($padTop + $plotH)
        : '';
@endphp

<x-layouts.app
    title="Dashboard Siswa"
    :breadcrumbs="[['label' => 'Home']]"
>
    <div
        x-data="{
            activePoint: @js($trendCount > 0 ? $points[$trendCount - 1] : null),
        }"
    >
        <x-page-header
            title="Dashboard"
            :description="'Periode aktif: '.$activePeriod"
        >
            <x-slot:actions>
                <x-button :href="route('student.classes.index')" variant="primary">Daftar Kelas</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="space-y-5">
        {{-- Tier 1: Unified Metric Strip --}}
        <div class="grid grid-cols-2 divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface sm:divide-y-0 sm:divide-x lg:grid-cols-4">
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Kelas Aktif</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['active_classes'] }}</p>
                <p class="mt-1 text-xs text-ink-2">Sudah disetujui</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Menunggu Verifikasi</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['pending_enrollments'] }}</p>
                <p class="mt-1 text-xs text-ink-2">Pengajuan kelas</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Evaluasi Diterima</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['assessments_count'] }}</p>
                <p class="mt-1 text-xs text-ink-2">Nilai &amp; catatan</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Rata-rata Nilai</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">
                    {{ $kpis['average_score'] !== null ? number_format($kpis['average_score'], 1) : '-' }}
                    @if ($kpis['average_grade'])
                        <span class="ml-1 text-sm font-medium text-brand">{{ $kpis['average_grade']->value }}</span>
                    @endif
                </p>
                <p class="mt-1 text-xs text-ink-2 tabular-nums">
                    {{ $kpis['highest_score'] !== null ? 'Tertinggi '.number_format($kpis['highest_score'], 1) : 'Belum ada skor' }}
                </p>
            </div>
        </div>

        {{-- Tier 2: Single Visual Insight Row (Score Trend + Weekly Practice) --}}
        <div class="grid gap-5 lg:grid-cols-12 items-stretch">
            <div class="lg:col-span-7">
                <x-card title="Perkembangan Nilai" class="h-full">
                    <x-slot:actions>
                        @if ($trendCount > 0)
                            <span class="text-xs text-ink-2 tabular-nums" x-show="activePoint" x-cloak>
                                <span class="font-medium text-ink" x-text="activePoint?.class_name"></span>
                                &middot;
                                <span x-text="activePoint?.full_date"></span>
                                &middot;
                                <span class="font-semibold text-brand" x-text="(activePoint?.score ?? '-') + ' (' + (activePoint?.grade ?? '-') + ')'"></span>
                            </span>
                        @endif
                    </x-slot:actions>

                    @if ($trendCount === 0)
                        <x-empty-state message="Belum ada skor penilaian untuk ditampilkan." />
                    @else
                        <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="h-44 w-full overflow-visible" role="img" aria-label="Grafik perkembangan nilai">
                            @foreach ([100, 75, 50, 25, 0] as $tick)
                                @php
                                    $tickY = round($padTop + ((100 - $tick) / 100) * $plotH, 1);
                                @endphp
                                <line
                                    x1="{{ $padX }}"
                                    y1="{{ $tickY }}"
                                    x2="{{ $chartWidth - $padX }}"
                                    y2="{{ $tickY }}"
                                    stroke="#E4E4E7"
                                    stroke-dasharray="{{ $tick === 0 ? '' : '3 3' }}"
                                    stroke-width="1"
                                />
                                <text x="{{ $padX - 8 }}" y="{{ $tickY + 3.5 }}" text-anchor="end" class="fill-[#71717A] text-[10px] tabular-nums">
                                    {{ $tick }}
                                </text>
                            @endforeach

                            @if ($trendCount > 1)
                                <polygon points="{{ $areaPoints }}" fill="#7A1C40" fill-opacity="0.07" />
                                <polyline
                                    points="{{ $polylinePoints }}"
                                    fill="none"
                                    stroke="#7A1C40"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            @endif

                            @foreach ($points as $point)
                                <g
                                    class="cursor-pointer"
                                    @mouseenter="activePoint = {{ Js::from($point) }}"
                                    @click="activePoint = {{ Js::from($point) }}"
                                >
                                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="12" fill="transparent" />
                                    <circle
                                        cx="{{ $point['x'] }}"
                                        cy="{{ $point['y'] }}"
                                        r="4"
                                        fill="#FFFFFF"
                                        stroke="#7A1C40"
                                        stroke-width="2"
                                    />
                                    <text
                                        x="{{ $point['x'] }}"
                                        y="{{ $padTop + $plotH + 17 }}"
                                        text-anchor="middle"
                                        class="fill-[#71717A] text-[10px] tabular-nums"
                                    >
                                        {{ $point['date'] }}
                                    </text>
                                </g>
                            @endforeach
                        </svg>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Latihan Minggu Ini" class="h-full">
                    <div class="grid grid-cols-7 gap-1.5 text-center">
                        @foreach ($weeklyMap as $day)
                            <div class="flex flex-col items-center rounded-md py-2 {{ $day['is_today'] ? 'bg-brand-tint' : '' }}" title="{{ $day['label'] }}: {{ $day['count'] }} sesi">
                                <span class="text-xs {{ $day['is_today'] ? 'font-semibold text-brand' : 'text-ink-3' }}">
                                    {{ $day['short'] }}
                                </span>
                                <span class="mt-1.5 text-sm font-semibold tabular-nums {{ $day['count'] > 0 ? 'text-ink' : 'text-ink-3' }}">
                                    {{ $day['count'] }}
                                </span>
                                <span class="mt-1 h-1.5 w-1.5 rounded-full {{ $day['count'] > 0 ? 'bg-brand' : 'bg-transparent' }}"></span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 border-t border-line pt-4">
                        <p class="text-xs text-ink-3">Sesi Berikutnya</p>
                        @if ($nextSchedule)
                            <p class="mt-1 text-sm font-medium text-ink">{{ $nextSchedule->danceClass?->name ?? '-' }}</p>
                            <p class="mt-0.5 text-xs text-ink-2 tabular-nums">
                                {{ $nextSchedule->day_of_week->label() }}, {{ $nextSchedule->time_range }} &middot; {{ $nextSchedule->room }}
                            </p>
                        @else
                            <p class="mt-1 text-sm text-ink-2">Belum ada jadwal latihan aktif.</p>
                        @endif
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Tier 3: Actionable Operational Section --}}
        <div class="grid gap-5 lg:grid-cols-12 items-stretch">
            <div class="lg:col-span-8">
                <x-card title="Jadwal Latihan Terdekat" :padded="false" class="h-full">
                    <x-slot:actions>
                        <x-button :href="route('student.schedules.index')" variant="secondary" size="sm">Lihat Jadwal</x-button>
                    </x-slot:actions>

                    @if ($upcomingSchedules->isEmpty())
                        <x-empty-state message="Belum ada jadwal latihan aktif.">
                            <x-slot:action>
                                <x-button :href="route('student.classes.index')" variant="primary" size="sm">Jelajahi Kelas</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-line text-left">
                                <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                                    <tr>
                                        <th class="px-4 py-2.5 w-12">No</th>
                                        <th class="px-4 py-2.5">Hari</th>
                                        <th class="px-4 py-2.5">Jam</th>
                                        <th class="px-4 py-2.5">Kelas</th>
                                        <th class="px-4 py-2.5">Ruangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line text-sm">
                                    @foreach ($upcomingSchedules as $schedule)
                                        <tr class="hover:bg-[#FAFAFA]">
                                            <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-3 font-medium text-ink">
                                                {{ $schedule->day_of_week->label() }}
                                                @if ($schedule->day_of_week->value === $todayIso)
                                                    <x-badge variant="brand" class="ml-1">Hari ini</x-badge>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">{{ $schedule->time_range }}</td>
                                            <td class="px-4 py-3">
                                                <p class="font-medium text-ink">{{ $schedule->danceClass?->name ?? '-' }}</p>
                                                <p class="mt-0.5 text-xs text-ink-3">{{ $schedule->danceClass?->teacher?->name ?? '-' }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-ink-2">{{ $schedule->room }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-4">
                <x-card title="Status Pendaftaran" class="h-full">
                    <x-slot:actions>
                        <x-button :href="route('student.enrollments.index')" variant="secondary" size="sm">Semua</x-button>
                    </x-slot:actions>

                    @if ($recentEnrollments->isEmpty())
                        <p class="text-sm text-ink-2">Belum ada pengajuan pendaftaran kelas.</p>
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($recentEnrollments as $enrollment)
                                <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-ink">{{ $enrollment->danceClass?->name ?? '-' }}</p>
                                        <p class="mt-0.5 text-xs text-ink-3 tabular-nums">{{ $enrollment->created_at?->format('d/m/Y') }}</p>
                                    </div>
                                    <x-badge :variant="$enrollment->status->badgeVariant()">
                                        {{ $enrollment->status->label() }}
                                    </x-badge>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
        </div>
    </div>
</x-layouts.app>
