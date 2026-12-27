<x-layouts.app
    title="Daftar Siswa"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('teacher.dashboard')],
        ['label' => 'Daftar Siswa'],
    ]"
>
    <x-page-header
        title="Daftar Siswa"
        description="Seluruh siswa aktif (disetujui) yang terdaftar pada kelas yang Anda ampu."
    />

    <x-table>
        <x-slot:toolbar>
            <x-filter-bar search-placeholder="Cari nama, email, atau telepon siswa...">
                <select name="dance_class_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua kelas saya</option>
                    @foreach ($classes as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('dance_class_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </x-filter-bar>
        </x-slot:toolbar>

        @if ($enrollments->isEmpty())
            <tr>
                <td colspan="7">
                    <x-empty-state message="Belum ada siswa aktif pada kelas yang sesuai filter." />
                </td>
            </tr>
        @else
            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5 w-12">No</th>
                    <th class="px-4 py-2.5">Nama Siswa</th>
                    <th class="px-4 py-2.5">Kelas</th>
                    <th class="px-4 py-2.5">Usia / Tanggal Lahir</th>
                    <th class="px-4 py-2.5">Telepon</th>
                    <th class="px-4 py-2.5">Tanggal Bergabung</th>
                    <th class="px-4 py-2.5 text-right">Nilai Terakhir</th>
                </tr>
            </x-slot:head>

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
                    <td class="px-4 py-3">
                        <p class="font-medium text-ink">{{ $enrollment->danceClass?->name ?? '-' }}</p>
                        @if ($enrollment->danceClass?->category)
                            <p class="mt-0.5 text-xs text-ink-3">{{ $enrollment->danceClass->category->name }}</p>
                        @endif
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
        @endif

        @if ($enrollments->total() > 0)
            <x-slot:footer>
                {{ $enrollments->links() }}
            </x-slot:footer>
        @endif
    </x-table>
</x-layouts.app>
