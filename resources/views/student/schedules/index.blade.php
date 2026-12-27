<x-layouts.app
    title="Jadwal Tari"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('student.dashboard')],
        ['label' => 'Jadwal Tari'],
    ]"
>
    <x-page-header
        title="Jadwal Tari"
        description="Jadwal latihan mingguan dari seluruh kelas aktif yang Anda ikuti."
    />

    @if ($hasApprovedClasses)
        <div class="mb-5 rounded-lg border border-line bg-surface p-4">
            <x-filter-bar :action="route('student.schedules.index')" :hide-search="true" :show-per-page="false">
                <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua kelas saya</option>
                    @foreach ($myClasses as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('dance_class_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>

                <select name="period" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $periodOption)
                        <option value="{{ $periodOption }}" @selected(request('period') === $periodOption)>{{ $periodOption }}</option>
                    @endforeach
                </select>
            </x-filter-bar>
        </div>
    @endif

    @if (! $hasApprovedClasses)
        <x-card :padded="false">
            <x-empty-state message="Belum ada jadwal tari karena Anda belum terdaftar di kelas aktif.">
                <x-slot:action>
                    <x-button :href="route('student.classes.index')" variant="primary">Lihat Daftar Kelas</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @elseif ($groupedSchedules->isEmpty())
        <x-card :padded="false">
            <x-empty-state message="Belum ada jadwal pembelajaran yang sesuai filter saat ini.">
                @if (request()->filled('dance_class_id') || request()->filled('period'))
                    <x-slot:action>
                        <x-button :href="route('student.schedules.index')" variant="secondary">Tampilkan semua jadwal</x-button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        </x-card>
    @else
        <div class="space-y-4">
            @foreach ($groupedSchedules as $group)
                <x-card :title="$group['day']->label()" :padded="false">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-left">
                            <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                                <tr>
                                    <th class="px-4 py-2.5 w-12">No</th>
                                    <th class="px-4 py-2.5 w-36">Jam</th>
                                    <th class="px-4 py-2.5">Kelas</th>
                                    <th class="px-4 py-2.5">Guru Pengajar</th>
                                    <th class="px-4 py-2.5">Ruangan</th>
                                    <th class="px-4 py-2.5">Periode</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line text-sm">
                                @foreach ($group['items'] as $schedule)
                                    <tr class="hover:bg-[#FAFAFA]">
                                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3 font-medium text-ink tabular-nums whitespace-nowrap">
                                            {{ $schedule->time_range }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-ink">{{ $schedule->danceClass?->name ?? '-' }}</p>
                                            @if ($schedule->danceClass?->category)
                                                <p class="mt-0.5 text-xs text-ink-3">{{ $schedule->danceClass->category->name }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-ink-2">{{ $schedule->danceClass?->teacher?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-ink">{{ $schedule->room }}</td>
                                        <td class="px-4 py-3 text-ink-2">{{ $schedule->period }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            @endforeach
        </div>
    @endif
</x-layouts.app>
