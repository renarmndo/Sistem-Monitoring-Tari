<x-layouts.app
    title="Jadwal Mengajar"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('teacher.dashboard')],
        ['label' => 'Jadwal Mengajar'],
    ]"
>
    <x-page-header
        title="Jadwal Mengajar"
        description="Jadwal sesi mengajar Anda berdasarkan hari, jam, ruangan, dan periode."
    />

    <x-table>
        <x-slot:toolbar>
            <x-filter-bar :action="route('teacher.schedules.index')" :hide-search="true">
                <select name="day_of_week" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua hari</option>
                    @foreach ($days as $day)
                        <option value="{{ $day->value }}" @selected((string) request('day_of_week') === (string) $day->value)>{{ $day->label() }}</option>
                    @endforeach
                </select>

                <select name="period" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $periodOption)
                        <option value="{{ $periodOption }}" @selected(request('period') === $periodOption)>{{ $periodOption }}</option>
                    @endforeach
                </select>
            </x-filter-bar>
        </x-slot:toolbar>

        @if ($schedules->isEmpty())
            <tr>
                <td colspan="8">
                    <x-empty-state message="Belum ada jadwal mengajar yang sesuai filter." />
                </td>
            </tr>
        @else
            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5 w-12">No</th>
                    <th class="px-4 py-2.5">Hari</th>
                    <th class="px-4 py-2.5">Jam</th>
                    <th class="px-4 py-2.5">Kelas</th>
                    <th class="px-4 py-2.5">Kategori</th>
                    <th class="px-4 py-2.5">Ruangan</th>
                    <th class="px-4 py-2.5">Periode</th>
                    <th class="px-4 py-2.5 text-right">Jumlah Siswa</th>
                </tr>
            </x-slot:head>

            @foreach ($schedules as $schedule)
                <tr class="hover:bg-[#FAFAFA]">
                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($schedules->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="px-4 py-3 font-medium text-ink">{{ $schedule->day_of_week->label() }}</td>
                    <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">{{ $schedule->time_range }}</td>
                    <td class="px-4 py-3 font-medium text-ink">
                        <a href="{{ route('teacher.classes.show', $schedule->danceClass) }}" class="hover:text-brand transition-colors">
                            {{ $schedule->danceClass?->name ?? '-' }}
                        </a>
                    </td>
                    <td class="px-4 py-3">
                        @if ($schedule->danceClass?->category)
                            <x-badge variant="brand">{{ $schedule->danceClass->category->name }}</x-badge>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-4 py-3 text-ink">{{ $schedule->room }}</td>
                    <td class="px-4 py-3 text-ink-2">{{ $schedule->period }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ $schedule->danceClass?->approved_enrollments_count ?? 0 }}
                    </td>
                </tr>
            @endforeach
        @endif

        @if ($schedules->total() > 0)
            <x-slot:footer>
                {{ $schedules->links() }}
            </x-slot:footer>
        @endif
    </x-table>
</x-layouts.app>
