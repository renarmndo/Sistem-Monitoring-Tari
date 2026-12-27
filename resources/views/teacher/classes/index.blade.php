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
                <td colspan="6">
                    <x-empty-state message="Belum ada kelas tari yang ditugaskan kepada Anda." />
                </td>
            </tr>
        @else
            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5">Nama Kelas</th>
                    <th class="px-4 py-2.5">Kategori</th>
                    <th class="px-4 py-2.5 text-right">Siswa / Kapasitas</th>
                    <th class="px-4 py-2.5 text-right">Jumlah Jadwal</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5 text-right">Aksi</th>
                </tr>
            </x-slot:head>

            @foreach ($classes as $class)
                <tr class="hover:bg-[#FAFAFA]">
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
                        <x-button :href="route('teacher.classes.show', $class)" variant="secondary" size="sm">
                            Detail
                        </x-button>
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
