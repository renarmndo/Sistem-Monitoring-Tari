@use('App\Enums\ClassStatus')

@php
    $hasClassFormErrors = $errors->isNotEmpty() && in_array(old('modal_context'), ['class_create', 'class_edit'], true);
    $oldClassEditId = $hasClassFormErrors ? old('editing_id') : null;
    $initialClassMode = $oldClassEditId ? 'edit' : 'create';
    $initialClassAction = $oldClassEditId
        ? route('admin.classes.update', $oldClassEditId)
        : route('admin.classes.store');
@endphp

<x-layouts.app
    title="Manajemen Kelas"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Kelas'],
    ]"
>
    <div
        x-data="{
            mode: @js($initialClassMode),
            editingId: @js($oldClassEditId),
            action: @js($initialClassAction),
            approvedCount: 0,
            form: {
                name: @js($hasClassFormErrors ? old('name', '') : ''),
                category_id: @js($hasClassFormErrors ? (string) old('category_id', '') : ''),
                teacher_id: @js($hasClassFormErrors ? (string) old('teacher_id', '') : ''),
                description: @js($hasClassFormErrors ? old('description', '') : ''),
                capacity: @js($hasClassFormErrors ? (string) old('capacity', '15') : '15'),
                status: @js($hasClassFormErrors ? old('status', ClassStatus::Open->value) : ClassStatus::Open->value),
            },
            openCreate() {
                this.mode = 'create';
                this.editingId = null;
                this.approvedCount = 0;
                this.action = @js(route('admin.classes.store'));
                this.form = {
                    name: '',
                    category_id: '',
                    teacher_id: '',
                    description: '',
                    capacity: '15',
                    status: @js(ClassStatus::Open->value),
                };
                this.$dispatch('open-modal', 'class-form-modal');
            },
            openEdit(item) {
                this.mode = 'edit';
                this.editingId = item.id;
                this.approvedCount = item.approved_count;
                this.action = item.update_url;
                this.form = {
                    name: item.name,
                    category_id: String(item.category_id),
                    teacher_id: String(item.teacher_id),
                    description: item.description ?? '',
                    capacity: String(item.capacity),
                    status: item.status,
                };
                this.$dispatch('open-modal', 'class-form-modal');
            }
        }"
    >
        <x-page-header
            title="Manajemen Kelas"
            description="Kelola kelas tari, kategori, guru pengajar, kuota kapasitas, dan status pendaftaran."
        >
            <x-slot:actions>
                <x-button variant="primary" @click="openCreate()">Tambah Kelas</x-button>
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
                    <td colspan="7">
                        <x-empty-state message="Belum ada kelas tari yang sesuai filter.">
                            <x-slot:action>
                                <x-button variant="primary" @click="openCreate()">Tambah Kelas</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Nama Kelas</th>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5">Guru Pengajar</th>
                        <th class="px-4 py-2.5 text-right">Kapasitas</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($classes as $class)
                    @php
                        $editPayload = [
                            'id' => $class->id,
                            'name' => $class->name,
                            'category_id' => $class->category_id,
                            'teacher_id' => $class->teacher_id,
                            'description' => $class->description,
                            'capacity' => $class->capacity,
                            'approved_count' => $class->approved_enrollments_count,
                            'status' => $class->status->value,
                            'update_url' => route('admin.classes.update', $class),
                        ];
                    @endphp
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
                        <td class="px-4 py-3 text-ink-2">{{ $class->teacher?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ $class->approved_enrollments_count }} / {{ $class->capacity }}
                        </td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$class->status->badgeVariant()">
                                {{ $class->status->label() }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi untuk '.$class->name">
                                <x-action-item @click="openEdit({{ Js::from($editPayload) }})">Edit Kelas</x-action-item>

                                @if ($class->status !== ClassStatus::Archived)
                                    <x-action-item variant="danger" @click="$dispatch('open-modal', 'archive-class-{{ $class->id }}')">
                                        Arsipkan Kelas
                                    </x-action-item>
                                @endif

                                @if ($class->enrollments_count === 0)
                                    <div class="my-1 border-t border-line"></div>
                                    <x-action-item variant="danger" @click="$dispatch('open-modal', 'delete-class-{{ $class->id }}')">
                                        Hapus Permanen
                                    </x-action-item>
                                @endif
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

        {{-- Form Modal Tambah / Edit Kelas --}}
        <x-modal
            name="class-form-modal"
            title="Form Kelas Tari"
            max-width="lg"
            :show="$hasClassFormErrors || request()->boolean('create')"
        >
            <form id="class-form" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="modal_context" :value="mode === 'edit' ? 'class_edit' : 'class_create'">
                <input type="hidden" name="editing_id" :value="editingId ?? ''">

                @if ($hasClassFormErrors)
                    <div class="rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs text-danger-text space-y-1">
                        @foreach ($errors->all() as $errorMessage)
                            <p>{{ $errorMessage }}</p>
                        @endforeach
                    </div>
                @endif

                <div>
                    <x-form.label for="cls_name" required>Nama kelas</x-form.label>
                    <input id="cls_name" name="name" type="text" x-model="form.name" required placeholder="Contoh: Ballet Kids Pemula" class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                    <x-form.error name="name" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.label for="cls_category" required>Kategori</x-form.label>
                        <select id="cls_category" name="category_id" x-model="form.category_id" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <x-form.error name="category_id" />
                    </div>

                    <div>
                        <x-form.label for="cls_teacher" required>Guru pengajar</x-form.label>
                        <select id="cls_teacher" name="teacher_id" x-model="form.teacher_id" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            <option value="">Pilih guru pengajar</option>
                            @foreach ($teachers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <x-form.error name="teacher_id" />
                    </div>
                </div>

                <div>
                    <x-form.label for="cls_desc" required>Deskripsi kelas</x-form.label>
                    <textarea id="cls_desc" name="description" rows="3" x-model="form.description" required placeholder="Jelaskan materi pembelajaran dan kebutuhan latihan..." class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"></textarea>
                    <x-form.error name="description" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.label for="cls_capacity" required>Kapasitas maksimal</x-form.label>
                        <input id="cls_capacity" name="capacity" type="number" min="1" max="500" x-model="form.capacity" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink tabular-nums focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <p x-show="mode === 'edit'" class="mt-1 text-xs text-ink-3 tabular-nums">
                            Saat ini terisi <span x-text="approvedCount"></span> siswa aktif.
                        </p>
                        <x-form.error name="capacity" />
                    </div>

                    <div>
                        <x-form.label for="cls_status" required>Status kelas</x-form.label>
                        <select id="cls_status" name="status" x-model="form.status" required class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}">{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <x-form.error name="status" />
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'class-form-modal')">Batal</x-button>
                <x-button type="submit" form="class-form" variant="primary">
                    <span x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Kelas'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>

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
    </div>
</x-layouts.app>
