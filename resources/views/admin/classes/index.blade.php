@use('App\Enums\ClassStatus')

<x-layouts.app
    title="Manajemen Kelas"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Kelas'],
    ]"
>
    <x-page-header
        title="Manajemen Kelas"
        description="Kelola kelas tari, kategori, guru pengajar, kuota kapasitas, dan status pendaftaran."
    >
        <x-slot:actions>
            <x-button :href="route('admin.classes.create')" variant="primary">Tambah Kelas</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table>
        <x-slot:toolbar>
            <x-filter-bar search-placeholder="Cari nama kelas...">
                <select name="category_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>

                <select name="teacher_id" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua guru</option>
                    @foreach ($teachers as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('teacher_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>

                <select name="status" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </x-filter-bar>
        </x-slot:toolbar>

        @if ($classes->isEmpty())
            <tr>
                <td colspan="6">
                    <x-empty-state message="Belum ada kelas tari yang sesuai filter.">
                        <x-slot:action>
                            <x-button :href="route('admin.classes.create')" variant="primary">Tambah Kelas</x-button>
                        </x-slot:action>
                    </x-empty-state>
                </td>
            </tr>
        @else
            <x-slot:head>
                <tr>
                    <th class="px-4 py-2.5">Nama Kelas</th>
                    <th class="px-4 py-2.5">Kategori</th>
                    <th class="px-4 py-2.5">Guru Pengajar</th>
                    <th class="px-4 py-2.5 text-right">Kapasitas</th>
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
                    <td class="px-4 py-3 text-ink-2">{{ $class->teacher?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-right tabular-nums">
                        {{ $class->approved_enrollments_count }} / {{ $class->capacity }}
                    </td>
                    <td class="px-4 py-3">
                        <x-badge :variant="$class->status->badgeVariant()">
                            {{ $class->status->label() }}
                        </x-badge>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                        <x-button :href="route('admin.classes.edit', $class)" variant="secondary" size="sm">
                            Edit
                        </x-button>

                        @if ($class->status !== ClassStatus::Archived)
                            <x-button
                                variant="danger-outline"
                                size="sm"
                                @click="$dispatch('open-modal', 'archive-class-{{ $class->id }}')"
                            >
                                Arsipkan
                            </x-button>
                        @endif

                        @if ($class->enrollments_count === 0)
                            <x-button
                                variant="danger-outline"
                                size="sm"
                                @click="$dispatch('open-modal', 'delete-class-{{ $class->id }}')"
                            >
                                Hapus
                            </x-button>
                        @endif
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

    @foreach ($classes as $class)
        @if ($class->status !== ClassStatus::Archived)
            <x-confirm-modal
                name="archive-class-{{ $class->id }}"
                title="Arsipkan kelas {{ $class->name }}?"
                message="Kelas yang diarsipkan tidak lagi tampil di katalog pendaftaran siswa, namun riwayat siswa dan nilai tetap tersimpan."
                :action="route('admin.classes.archive', $class)"
                method="PATCH"
                confirm-label="Arsipkan Kelas"
                confirm-variant="danger"
            />
        @endif

        @if ($class->enrollments_count === 0)
            <x-confirm-modal
                name="delete-class-{{ $class->id }}"
                title="Hapus permanen kelas {{ $class->name }}?"
                message="Kelas ini belum memiliki pendaftaran sehingga dapat dihapus permanen beserta jadwal terkait."
                :action="route('admin.classes.destroy', $class)"
                method="DELETE"
                confirm-label="Hapus Kelas"
                confirm-variant="danger"
            />
        @endif
    @endforeach
</x-layouts.app>
