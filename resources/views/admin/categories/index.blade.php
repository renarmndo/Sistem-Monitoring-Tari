@php
    $categoryErrors = $errors->getBag('category');
    $hasCategoryErrors = $categoryErrors->isNotEmpty();
    $oldEditingId = $hasCategoryErrors ? old('editing_id') : null;
    $initialMode = $oldEditingId ? 'edit' : 'create';
    $initialAction = $oldEditingId
        ? route('admin.categories.update', $oldEditingId)
        : route('admin.categories.store');
@endphp

<x-layouts.app
    title="Manajemen Kategori"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('admin.dashboard')],
        ['label' => 'Manajemen Kategori'],
    ]"
>
    <div
        x-data="{
            mode: @js($initialMode),
            editingId: @js($oldEditingId),
            action: @js($initialAction),
            form: {
                name: @js($hasCategoryErrors ? old('name', '') : ''),
                age_range: @js($hasCategoryErrors ? old('age_range', '') : ''),
                description: @js($hasCategoryErrors ? old('description', '') : ''),
                is_active: @js($hasCategoryErrors ? (bool) old('is_active', true) : true),
            },
            openCreate() {
                this.mode = 'create';
                this.editingId = null;
                this.action = @js(route('admin.categories.store'));
                this.form = { name: '', age_range: '', description: '', is_active: true };
                this.$dispatch('open-modal', 'category-form-modal');
            },
            openEdit(category) {
                this.mode = 'edit';
                this.editingId = category.id;
                this.action = category.update_url;
                this.form = {
                    name: category.name,
                    age_range: category.age_range ?? '',
                    description: category.description ?? '',
                    is_active: Boolean(category.is_active),
                };
                this.$dispatch('open-modal', 'category-form-modal');
            }
        }"
    >
        <x-page-header
            title="Manajemen Kategori"
            description="Kelola kategori program kelas tari seperti Kids, Teen, dan Adult."
        >
            <x-slot:actions>
                <x-button variant="primary" @click="openCreate()">Tambah Kategori</x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table>
            <x-slot:toolbar>
                <x-filter-bar search-placeholder="Cari nama atau rentang usia...">
                    <select name="status" class="h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15">
                        <option value="">Semua status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                    </select>
                </x-filter-bar>
            </x-slot:toolbar>

            @if ($categories->isEmpty())
                <tr>
                    <td colspan="6">
                        <x-empty-state message="Belum ada kategori kelas yang sesuai filter.">
                            <x-slot:action>
                                <x-button variant="primary" @click="openCreate()">Tambah Kategori</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    </td>
                </tr>
            @else
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-2.5 w-12">No</th>
                        <th class="px-4 py-2.5">Nama Kategori</th>
                        <th class="px-4 py-2.5">Rentang Usia</th>
                        <th class="px-4 py-2.5 text-right">Jumlah Kelas</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right w-16">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($categories as $category)
                    @php
                        $categoryPayload = [
                            'id' => $category->id,
                            'name' => $category->name,
                            'age_range' => $category->age_range,
                            'description' => $category->description,
                            'is_active' => $category->is_active,
                            'update_url' => route('admin.categories.update', $category),
                        ];
                    @endphp
                    <tr class="hover:bg-[#FAFAFA]">
                        <td class="px-4 py-3 text-ink-3 tabular-nums">{{ ($categories->firstItem() ?? 1) + $loop->index }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-ink">{{ $category->name }}</p>
                            @if ($category->description)
                                <p class="mt-0.5 text-xs text-ink-3 line-clamp-1">{{ $category->description }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-ink-2">{{ $category->age_range ?: '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $category->dance_classes_count }}</td>
                        <td class="px-4 py-3">
                            <x-badge :variant="$category->is_active ? 'success' : 'neutral'">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <x-action-menu :label="'Aksi untuk '.$category->name">
                                <x-action-item @click="openEdit({{ Js::from($categoryPayload) }})">Edit Kategori</x-action-item>
                                <div class="my-1 border-t border-line"></div>
                                <x-action-item variant="danger" @click="$dispatch('open-modal', 'delete-category-{{ $category->id }}')">Hapus Kategori</x-action-item>
                            </x-action-menu>
                        </td>
                    </tr>
                @endforeach
            @endif

            @if ($categories->total() > 0)
                <x-slot:footer>
                    {{ $categories->links() }}
                </x-slot:footer>
            @endif
        </x-table>

        {{-- Form Modal Tambah / Edit Kategori --}}
        <x-modal
            name="category-form-modal"
            title="Form Kategori Kelas"
            max-width="lg"
            :show="$hasCategoryErrors"
        >
            <form id="category-form" method="POST" :action="action" class="space-y-4">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="editing_id" :value="editingId ?? ''">

                @if ($hasCategoryErrors)
                    <div class="rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs text-danger-text">
                        Periksa kembali isian kategori di bawah ini.
                    </div>
                @endif

                <div>
                    <x-form.label for="cat_name" required>Nama kategori</x-form.label>
                    <input
                        id="cat_name"
                        name="name"
                        type="text"
                        x-model="form.name"
                        required
                        placeholder="Contoh: Kids"
                        class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    >
                    <x-form.error name="name" bag="category" />
                </div>

                <div>
                    <x-form.label for="cat_age_range">Rentang usia</x-form.label>
                    <input
                        id="cat_age_range"
                        name="age_range"
                        type="text"
                        x-model="form.age_range"
                        placeholder="Contoh: 5–12 tahun"
                        class="w-full h-9 rounded-md border border-line-strong bg-surface px-3 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    >
                    <x-form.error name="age_range" bag="category" />
                </div>

                <div>
                    <x-form.label for="cat_description">Deskripsi</x-form.label>
                    <textarea
                        id="cat_description"
                        name="description"
                        rows="3"
                        x-model="form.description"
                        placeholder="Penjelasan singkat program kategori..."
                        class="w-full rounded-md border border-line-strong bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-3 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/15"
                    ></textarea>
                    <x-form.error name="description" bag="category" />
                </div>

                <div class="flex items-start justify-between gap-4 pt-1">
                    <div>
                        <label for="cat_is_active" class="block text-sm font-medium text-ink cursor-pointer">Status aktif</label>
                        <p class="mt-0.5 text-xs text-ink-3">Kategori aktif tampil di katalog dan pilihan pembuatan kelas.</p>
                    </div>
                    <div class="shrink-0 pt-0.5">
                        <input type="hidden" name="is_active" value="0">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input id="cat_is_active" type="checkbox" name="is_active" value="1" x-model="form.is_active" class="peer sr-only">
                            <span class="h-5 w-9 rounded-full bg-line-strong transition-colors peer-checked:bg-brand after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </label>
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'category-form-modal')">Batal</x-button>
                <x-button type="submit" form="category-form" variant="primary">
                    <span x-text="mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Kategori'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>

        @foreach ($categories as $category)
            <x-confirm-modal
                name="delete-category-{{ $category->id }}"
                title="Hapus kategori {{ $category->name }}?"
                message="Kategori yang masih digunakan oleh kelas tidak dapat dihapus. Pastikan tidak ada kelas yang bergantung pada kategori ini."
                :action="route('admin.categories.destroy', $category)"
                method="DELETE"
                confirm-label="Hapus Kategori"
                confirm-variant="danger"
            />
        @endforeach
    </div>
</x-layouts.app>
