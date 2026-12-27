<x-layouts.app
    :title="$danceClass->name"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('teacher.dashboard')],
        ['label' => 'Kelas Saya', 'url' => route('teacher.classes.index')],
        ['label' => $danceClass->name],
    ]"
>
    <x-page-header
        :title="$danceClass->name"
        description="Informasi kelas, jadwal mengajar, dan daftar siswa aktif."
    />

    <div class="space-y-5">
        {{-- Ringkasan Info Kelas --}}
        <x-card title="Informasi Kelas">
            <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs text-ink-3">Kategori</dt>
                    <dd class="mt-1">
                        @if ($danceClass->category)
                            <x-badge variant="brand">{{ $danceClass->category->name }}</x-badge>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Siswa / Kapasitas</dt>
                    <dd class="mt-0.5 font-medium text-ink tabular-nums">
                        {{ $danceClass->approved_enrollments_count }} / {{ $danceClass->capacity }} siswa
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Sisa Kuota</dt>
                    <dd class="mt-0.5 font-medium text-ink tabular-nums">{{ $danceClass->remaining_capacity }} kursi</dd>
                </div>
                <div>
                    <dt class="text-xs text-ink-3">Status Kelas</dt>
                    <dd class="mt-1">
                        <x-badge :variant="$danceClass->status->badgeVariant()">
                            {{ $danceClass->status->label() }}
                        </x-badge>
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4 border-t border-line pt-3">
                    <dt class="text-xs text-ink-3">Deskripsi</dt>
                    <dd class="mt-1 text-ink-2 leading-6 whitespace-pre-line">{{ $danceClass->description }}</dd>
                </div>
            </dl>
        </x-card>

        {{-- Jadwal Kelas --}}
        <x-card title="Jadwal Mengajar Kelas Ini" :padded="false">
            @if ($danceClass->schedules->isEmpty())
                <x-empty-state message="Belum ada jadwal yang ditetapkan untuk kelas ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                            <tr>
                                <th class="px-4 py-2.5 w-12">No</th>
                                <th class="px-4 py-2.5">Hari</th>
                                <th class="px-4 py-2.5">Jam</th>
                                <th class="px-4 py-2.5">Ruangan</th>
                                <th class="px-4 py-2.5">Periode</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-sm">
                            @foreach ($danceClass->schedules as $schedule)
                                <tr class="hover:bg-[#FAFAFA]">
                                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $schedule->day_of_week->label() }}</td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums whitespace-nowrap">{{ $schedule->time_range }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $schedule->room }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $schedule->period }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- Daftar Siswa Approved --}}
        <x-card title="Siswa Terdaftar ({{ $danceClass->approved_enrollments_count }})" :padded="false">
            @if ($enrollments->isEmpty())
                <x-empty-state message="Belum ada siswa aktif yang terdaftar di kelas ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-left">
                        <thead class="bg-[#FAFAFA] text-xs font-medium text-ink-2">
                            <tr>
                                <th class="px-4 py-2.5 w-12">No</th>
                                <th class="px-4 py-2.5">Nama Siswa</th>
                                <th class="px-4 py-2.5">Usia / Tanggal Lahir</th>
                                <th class="px-4 py-2.5">Telepon</th>
                                <th class="px-4 py-2.5">Tanggal Disetujui</th>
                                <th class="px-4 py-2.5 text-right">Nilai Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line text-sm">
                            @foreach ($enrollments as $enrollment)
                                @php
                                    $student = $enrollment->student;
                                    $dob = $student?->studentProfile?->date_of_birth;
                                    $latestAssessment = $enrollment->assessments->first();
                                @endphp
                                <tr class="hover:bg-[#FAFAFA]">
                                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($enrollments->firstItem() ?? 1) + $loop->index }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-ink">{{ $student?->name ?? '-' }}</p>
                                        <p class="mt-0.5 text-xs text-ink-3">{{ $student?->email ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums">
                                        @if ($dob)
                                            {{ $dob->age }} tahun ({{ $dob->format('d/m/Y') }})
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums">{{ $student?->phone ?: '-' }}</td>
                                    <td class="px-4 py-3 text-ink-2 tabular-nums">
                                        {{ $enrollment->verified_at?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">
                                        @if ($latestAssessment && $latestAssessment->score !== null)
                                            <span class="font-medium text-ink">{{ number_format((float) $latestAssessment->score, 2) }}</span>
                                            @if ($latestAssessment->grade)
                                                <x-badge variant="brand" class="ml-1">{{ $latestAssessment->grade->value }}</x-badge>
                                            @endif
                                        @elseif ($latestAssessment)
                                            <span class="text-xs text-ink-3">Evaluasi saja</span>
                                        @else
                                            <span class="text-ink-3">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($enrollments->hasPages())
                    <div class="border-t border-line px-4 py-3">
                        {{ $enrollments->links() }}
                    </div>
                @endif
            @endif
        </x-card>
    </div>
</x-layouts.app>
