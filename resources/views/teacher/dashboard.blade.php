<x-layouts.app
    title="Dashboard Guru"
    :breadcrumbs="[['label' => 'Home']]"
>
    <x-page-header
        title="Dashboard"
        :description="($activePeriod !== '' ? 'Periode aktif: '.$activePeriod.' · ' : '').($canGrade ? 'Akses input nilai aktif' : 'Mode catatan evaluasi')"
    >
        <x-slot:actions>
            <x-button :href="route('teacher.assessments.index')" variant="primary">Penilaian Siswa</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{-- Tier 1: Unified Metric Strip --}}
        <div class="grid grid-cols-2 divide-y divide-line overflow-hidden rounded-lg border border-line bg-surface sm:divide-y-0 sm:divide-x lg:grid-cols-4">
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Kelas Diampu</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['classes_count'] }}</p>
                <p class="mt-1 text-xs text-ink-2">Kelas aktif</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Siswa Aktif</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['students_count'] }}</p>
                <p class="mt-1 text-xs text-ink-2 tabular-nums">Okupansi {{ $kpis['occupancy_percent'] }}%</p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Sesi / Minggu</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $kpis['weekly_sessions'] }}</p>
                <p class="mt-1 text-xs text-ink-2 tabular-nums">
                    {{ $kpis['today_sessions'] > 0 ? $kpis['today_sessions'].' sesi hari ini' : 'Tidak ada sesi hari ini' }}
                </p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-ink-3">Progres Penilaian</p>
                <p class="mt-1.5 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $gradingProgress['percent'] }}%</p>
                <p class="mt-1 text-xs text-ink-2 tabular-nums">
                    {{ $gradingProgress['graded'] }}/{{ $gradingProgress['total'] }} siswa &middot; Rata-rata {{ $kpis['average_score'] !== null ? number_format($kpis['average_score'], 1) : '-' }}
                </p>
            </div>
        </div>

        {{-- Tier 2: Single Visual Insight Row (Weekly Workload + Classes Capacity) --}}
        <div class="grid gap-5 lg:grid-cols-12 items-stretch">
            <div class="lg:col-span-7">
                <x-card title="Beban Mengajar Mingguan" class="h-full">
                    <x-slot:actions>
                        <span class="text-xs text-ink-3 tabular-nums">{{ $kpis['weekly_sessions'] }} sesi per minggu</span>
                    </x-slot:actions>

                    <div class="relative pt-4 pb-1">
                        <div class="pointer-events-none absolute inset-x-0 top-4 bottom-7 flex flex-col justify-between">
                            <div class="border-t border-dashed border-line"></div>
                            <div class="border-t border-line"></div>
                        </div>

                        <div class="relative grid h-40 grid-cols-7 items-end gap-3">
                            @foreach ($weeklyWorkload as $dayRow)
                                @php
                                    $barPct = $dayRow['count'] > 0
                                        ? max(14, (int) round(($dayRow['count'] / $maxDailySessions) * 100))
                                        : 4;
                                @endphp
                                <div class="flex h-full flex-col items-center justify-end" title="{{ $dayRow['label'] }}: {{ $dayRow['count'] }} sesi">
                                    <span class="mb-1.5 text-xs tabular-nums {{ $dayRow['count'] > 0 ? 'font-medium text-ink' : 'text-ink-3' }}">
                                        {{ $dayRow['count'] }}
                                    </span>
                                    <div class="flex h-28 w-full max-w-[30px] items-end justify-center">
                                        <div
                                            class="w-full rounded-t {{ $dayRow['count'] === 0 ? 'bg-line' : ($dayRow['is_today'] ? 'bg-brand' : 'bg-zinc-300') }}"
                                            style="height: {{ $barPct }}%"
                                        ></div>
                                    </div>
                                    <span class="mt-2 text-xs {{ $dayRow['is_today'] ? 'font-semibold text-brand' : 'text-ink-3' }}">
                                        {{ $dayRow['short'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Kelas Diampu" class="h-full">
                    <x-slot:actions>
                        <x-button :href="route('teacher.classes.index')" variant="secondary" size="sm">Semua</x-button>
                    </x-slot:actions>

                    @if ($classes->isEmpty())
                        <p class="text-sm text-ink-2">Belum ada kelas yang ditugaskan.</p>
                    @else
                        <div class="space-y-4">
                            @foreach ($classes as $class)
                                @php
                                    $pct = $class->capacity > 0
                                        ? min(100, (int) round(($class->approved_enrollments_count / $class->capacity) * 100))
                                        : 0;
                                @endphp
                                <div>
                                    <div class="flex items-baseline justify-between gap-3">
                                        <a href="{{ route('teacher.classes.show', $class) }}" class="truncate text-sm font-medium text-ink hover:text-brand">
                                            {{ $class->name }}
                                        </a>
                                        <span class="shrink-0 text-xs text-ink-2 tabular-nums">
                                            {{ $class->approved_enrollments_count }} / {{ $class->capacity }}
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-neutral-bg">
                                        <div class="h-full rounded-full bg-brand" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        {{-- Tier 3: Actionable Operational Table --}}
        <x-card title="Jadwal Mengajar Terdekat" :padded="false">
            <x-slot:actions>
                <x-button :href="route('teacher.schedules.index')" variant="secondary" size="sm">
                    Lihat Semua
                </x-button>
            </x-slot:actions>

            @if ($upcomingSchedules->isEmpty())
                <x-empty-state message="Belum ada jadwal mengajar yang ditetapkan." />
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
                                        @if ($schedule->danceClass?->category)
                                            <p class="mt-0.5 text-xs text-ink-3">{{ $schedule->danceClass->category->name }}</p>
                                        @endif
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
</x-layouts.app>
