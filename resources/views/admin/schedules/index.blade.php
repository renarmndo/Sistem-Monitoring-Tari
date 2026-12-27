@php
    $scheduleErrors = $errors->getBag('schedule');
    $hasScheduleErrors = $scheduleErrors->isNotEmpty();
    $oldEditingId = $hasScheduleErrors ? old('editing_id') : null;
    $initialMode = $oldEditingId ? 'edit' : 'create';
    $initialAction = $oldEditingId
        ? route('admin.schedules.update', $oldEditingId)
        : route('admin.schedules.store');
@endphp

<x-layouts.app
    title="Manajemen Jadwal"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Jadwal'],
    ]"
>
    <div
        x-data="{
            mode: @js($initialMode),
            editingId: @js($oldEditingId),
            action: @js($initialAction),
            defaultPeriod: @js($activePeriod),
            form: {
                dance_class_id: @js($hasScheduleErrors ? (string) old('dance_class_id', '') : ''),
                day_of_week: @js($hasScheduleErrors ? (string) old('day_of_week', '1') : '1'),
                start_time: @js($hasScheduleErrors ? old('start_time', '09:00') : '09:00'),
                end_time: @js($hasScheduleErrors ? old('end_time', '10:30') : '10:30'),
                period: @js($hasScheduleErrors ? old('period', $activePeriod) : $activePeriod),
                room: @js($hasScheduleErrors ? old('room', '') : ''),
            },
            openCreate() {
                this.mode = 'create';
                this.editingId = null;
                this.action = @js(route('admin.schedules.store'));
                this.form = {
                    dance_class_id: '',
                    day_of_week: '1',
                    start_time: '09:00',
                    end_time: '10:30',
                    period: this.defaultPeriod,
                    room: '',
                };
                this.$dispatch('open-modal', 'schedule-form-modal');
            },
            openEdit(schedule) {
                this.mode = 'edit';
                this.editingId = schedule.id;
                this.action = schedule.update_url;
                this.form = {
                    dance_class_id: String(schedule.dance_class_id),
                    day_of_week: String(schedule.day_of_week),
                    start_time: schedule.start_time,
                    end_time: schedule.end_time,
                    period: schedule.period,
                    room: schedule.room,
                };
                this.$dispatch('open-modal', 'schedule-form-modal');
            }
        }"
    >
        <x-page-header
            title="Manajemen Jadwal"
            description="Atur hari, jam, ruangan, dan periode pembelajaran kelas dengan deteksi bentrok otomatis."
        >
            <x-slot:actions>
                <x-button variant="primary" @click="openCreate()">Tambah Jadwal</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table>
            <x-slot:toolbar>
                <x-filter-bar search-placeholder="Cari kelas, ruangan, periode...">
                    <select name="period" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua periode</option>
                        @foreach ($periods as $periodOption)
                            <option value="{{ $periodOption }}" @selected(request('period') === $periodOption)>{{ $periodOption }}</option>
                        @endforeach
                    </select>

                    <select name="day_of_week" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua hari</option>
                        @foreach ($days as $day)
                            <option value="{{ $day->value }}" @selected((string) request('day_of_week') === (string) $day->value)>{{ $day->label() }}</option>
                        @endforeach
                    </select>

                    <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua kelas</option>
                        @foreach ($classes as $id => $label)
                            <option value="{{ $id }}" @selected((string) request('dance_class_id') === (string) $id)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="room" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua ruangan</option>
                        @foreach ($rooms as $roomOption)
                            <option value="{{ $roomOption }}" @selected(request('room') === $roomOption)>{{ $roomOption }}</option>
                        @endforeach
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>

            @if ($schedules->isEmpty())
                <tr>
                    <td colspan="8">
                        <x-empty-state message="Belum ada jadwal pembelajaran yang sesuai filter.">
                            <x-slot:action>
                                <x-button variant="primary" @click="openCreate()">Tambah Jadwal</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Hari</th>
                        <th class="px-4 py-2.5">Jam</th>
                        <th class="px-4 py-2.5">Kelas</th>
                        <th class="px-4 py-2.5">Guru Pengajar</th>
                        <th class="px-4 py-2.5">Ruangan</th>
                        <th class="px-4 py-2.5">Periode</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($schedules as $schedule)
                    @php
                        $schedulePayload = [
                            'id' => $schedule->id,
                            'dance_class_id' => $schedule->dance_class_id,
                            'day_of_week' => $schedule->day_of_week->value,
                            'start_time' => substr((string) $schedule->start_time, 0, 5),
                            'end_time' => substr((string) $schedule->end_time, 0, 5),
                            'period' => $schedule->period,
                            'room' => $schedule->room,
                            'update_url' => route('admin.schedules.update', $schedule),
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($schedules->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3 font-medium text-ink">{{ $schedule->day_of_week->label() }}</td>
                        <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">{{ $schedule->time_range }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $schedule->danceClass?->name ?? '-' }}</p>
                            @if ($schedule->danceClass?->category)
                                <p class="mt-0.5 text-xs text-ink-3">{{ $schedule->danceClass->category->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-2">{{ $schedule->danceClass?->teacher?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-ink">{{ $schedule->room }}</td>
                        <td class="px-4 py-3 text-ink-2">{{ $schedule->period }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi jadwal '.($schedule->danceClass?->name ?? '')">
                                <x-action-item @click="openEdit({{ Js::from($schedulePayload) }})">Edit Jadwal</x-action-item>
                                <div class="my-1 border-t border-line"></div>
                                <x-action-item variant="danger" @click="$dispatch('open-modal', 'delete-schedule-{{ $schedule->id }}')">Hapus Jadwal</x-action-item>
                            </x-action-menu>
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

        {{-- Form Modal Tambah / Edit Jadwal --}}
        <x-modal
            name="schedule-form-modal"
            title="Form Jadwal Pembelajaran"
            max-width="lg"
            :show="$hasScheduleErrors"
        >
            <form id="schedule-form" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="editing_id" :value="editingId ?? ''">

                @if ($hasScheduleErrors)
                    <div class="rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs text-danger-text space-y-1">
                        @foreach ($scheduleErrors->all() as $errorMessage)
                            <p>{{ $errorMessage }}</p>
                        @endforeach
                    </div>
                @endif

                <div>
                    <x-form.label for="sched_class" required>Kelas tari</x-form.label>
                    <select
                        id="sched_class"
                        name="dance_class_id"
                        x-model="form.dance_class_id"
                        required
                        class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    >
                        <option value="">Pilih kelas tari</option>
                        @foreach ($classes as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-form.error name="dance_class_id" bag="schedule" />
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <x-form.label for="sched_day" required>Hari</x-form.label>
                        <select
                            id="sched_day"
                            name="day_of_week"
                            x-model="form.day_of_week"
                            required
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                            @foreach ($days as $day)
                                <option value="{{ $day->value }}">{{ $day->label() }}</option>
                            @endforeach
                        </select>
                        <x-form.error name="day_of_week" bag="schedule" />
                    </div>

                    <div>
                        <x-form.label for="sched_start" required>Jam mulai</x-form.label>
                        <input
                            id="sched_start"
                            name="start_time"
                            type="time"
                            x-model="form.start_time"
                            required
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                        <x-form.error name="start_time" bag="schedule" />
                    </div>

                    <div>
                        <x-form.label for="sched_end" required>Jam selesai</x-form.label>
                        <input
                            id="sched_end"
                            name="end_time"
                            type="time"
                            x-model="form.end_time"
                            required
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                        <x-form.error name="end_time" bag="schedule" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.label for="sched_period" required>Periode</x-form.label>
                        <input
                            id="sched_period"
                            name="period"
                            type="text"
                            x-model="form.period"
                            required
                            placeholder="Semester Ganjil 2026/2027"
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                        <x-form.error name="period" bag="schedule" />
                    </div>

                    <div>
                        <x-form.label for="sched_room" required>Ruangan</x-form.label>
                        <input
                            id="sched_room"
                            name="room"
                            type="text"
                            x-model="form.room"
                            required
                            placeholder="Contoh: Studio A"
                            class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                        >
                        <x-form.error name="room" bag="schedule" />
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'schedule-form-modal')">Batal</x-button>
                <x-button type="submit" form="schedule-form" variant="primary">
                    <span x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Jadwal'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>

        @foreach ($schedules as $schedule)
            <x-confirm-modal
                name="delete-schedule-{{ $schedule->id }}"
                title="Hapus jadwal {{ $schedule->danceClass?->name }}?"
                :message="'Jadwal hari '.$schedule->day_of_week->label().' pukul '.$schedule->time_range.' di '.$schedule->room.' akan dihapus.'"
                :action="route('admin.schedules.destroy', $schedule)"
                method="DELETE"
                confirm-label="Hapus Jadwal"
                confirm-variant="danger"
            />
        @endforeach
    </div>
</x-layouts.app>
