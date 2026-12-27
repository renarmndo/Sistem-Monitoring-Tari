<x-layouts.app
    title="Kelas Saya"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('teacher.dashboard')],
        ['label' => 'Kelas Saya'],
    ]"
>
    <x-page-header
        title="Kelas Saya"
        description="Daftar kelas tari yang ditugaskan kepada Anda."
    />

    <x-table>
        <x-slot:toolbar>
            <x-filter-bar search-placeholder="Cari nama kelas..." />
        </x-slot:toolbar>

        @if ($classes->isEmpty())
            <tr>
                <td colspan="7">
                    <x-empty-state message="Belum ada kelas tari yang ditugaskan kepada Anda." />
                </td>
            </tr>
        @else
            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5 w-12">No</th>
                    <th class="px-4 py-2.5">Nama Kelas</th>
                    <th class="px-4 py-2.5">Kategori</th>
                    <th class="px-4 py-2.5 text-right">Siswa / Kapasitas</th>
                    <th class="px-4 py-2.5 text-right">Jumlah Jadwal</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                </tr>
            </x-slot:head>

            @foreach ($classes as $class)
                <tr class="hover:bg-[#FAFAFA]">
                    <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($classes->firstItem() ?? 1) + $loop->index }}</td>
                    <td class="px-4 py-3 font-medium text-ink">{{ $class->name }}</td>
                    <td class="px-4 py-3">
                        @if ($class->category)
                            <x-badge variant="brand">{{ $class->category->name }}</x-badge>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ $class->approved_enrollments_count }} / {{ $class->capacity }}
                    </td>
                    <td class="px-4 py-3 text-right tabular-nums">{{ $class->schedules_count }}</td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$class->status->badgeVariant()">
                            {{ $class->status->label() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <x-action-menu :label="'Aksi kelas '.$class->name">
                            <x-action-item :href="route('teacher.classes.show', $class)">Lihat Detail Kelas</x-action-item>
                            <x-action-item :href="route('teacher.assessments.index', ['dance_class_id' => $class->id])">Penilaian Siswa</x-action-item>
                        </x-action-menu>
                    </td>
                </tr>
            @endforeach
        @endif

        @if ($classes->total() > 0)
            <x-slot:footer>
                {{ $classes->links() }}
            </x-slot:footer>
        @endif
    </x-table>
</x-layouts.app>
