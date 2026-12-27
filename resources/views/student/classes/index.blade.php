@use('App\Enums\ClassStatus')
@use('App\Enums\EnrollmentStatus')

<x-layouts.app
    title="Daftar Kelas"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('student.dashboard')],
        ['label' => 'Daftar Kelas'],
    ]"
>
    <x-page-header
        title="Daftar Kelas"
        description="Jelajahi kelas tari yang tersedia berdasarkan kategori, jadwal, dan kapasitas."
    >
        <x-slot:actions>
            <x-button :href="route('student.enrollments.index')" variant="secondary">
                Status Pendaftaran
                @if ($pendingCount > 0)
                    <span class="ml-1 rounded bg-warning-bg px-1.5 py-0.5 text-[11px] font-medium text-warning-text tabular-nums">
                        {{ $pendingCount }}
                    </span>
                @endif
            </x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Category Pills & Search --}}
    <div class="mb-5 flex flex-col gap-3 rounded-lg border border-line bg-surface p-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-1.5">
            <a
                href="{{ route('student.classes.index', array_filter(['search' => request('search')])) }}"
                @class([
                    'inline-flex h-8 items-center rounded-md border px-3 text-xs font-medium transition-colors',
                    'border-brand bg-brand-tint text-brand' => blank($activeCategorySlug),
                    'border-line-strong bg-surface text-ink-2 hover:bg-neutral-bg hover:text-ink' => filled($activeCategorySlug),
                ])
            >
                Semua
            </a>

            @foreach ($categories as $category)
                <a
                    href="{{ route('student.classes.index', array_filter(['category' => $category->slug, 'search' => request('search')])) }}"
                    @class([
                        'inline-flex h-8 items-center rounded-md border px-3 text-xs font-medium transition-colors',
                        'border-brand bg-brand-tint text-brand' => $activeCategorySlug === $category->slug,
                        'border-line-strong bg-surface text-ink-2 hover:bg-neutral-bg hover:text-ink' => $activeCategorySlug !== $category->slug,
                    ])
                >
                    {{ $category->name }}
                </a>
            @endforeach
        </div>

        <x-filter-bar
            :action="route('student.classes.index')"
            search-placeholder="Cari nama kelas atau guru..."
            :show-per-page="false"
            :preserve="['category']"
        />
    </div>

    {{-- Class Grid --}}
    @if ($classes->isEmpty())
        <x-card :padded="false">
            <x-empty-state message="Belum ada kelas tari yang sesuai dengan pencarian atau kategori ini.">
                @if (request()->filled('search') || filled($activeCategorySlug))
                    <x-slot:action>
                        <x-button :href="route('student.classes.index')" variant="secondary">
                            Tampilkan semua kelas
                        </x-button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($classes as $class)
                @php
                    $enrollment = $activeEnrollments->get($class->id);
                    $isFull = $class->remaining_capacity <= 0;
                    $isClosed = $class->status === ClassStatus::Closed;

                    if ($enrollment?->status === EnrollmentStatus::Approved) {
                        $statusBadge = ['label' => 'Sudah Terdaftar', 'variant' => 'success'];
                    } elseif ($enrollment?->status === EnrollmentStatus::Pending) {
                        $statusBadge = ['label' => 'Menunggu Verifikasi', 'variant' => 'warning'];
                    } elseif ($isClosed) {
                        $statusBadge = ['label' => 'Ditutup', 'variant' => 'neutral'];
                    } elseif ($isFull) {
                        $statusBadge = ['label' => 'Penuh', 'variant' => 'danger'];
                    } else {
                        $statusBadge = ['label' => 'Dibuka', 'variant' => 'success'];
                    }
                @endphp

                <article class="flex h-full flex-col justify-between rounded-lg border border-line bg-surface p-5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            @if ($class->category)
                                <x-badge variant="brand">{{ $class->category->name }}</x-badge>
                            @endif
                            <x-badge :variant="$statusBadge['variant']">{{ $statusBadge['label'] }}</x-badge>
                        </div>

                        <h2 class="mt-3 text-base font-semibold text-ink">{{ $class->name }}</h2>
                        <p class="mt-1 text-xs text-ink-3">
                            Guru pengajar: <span class="text-ink-2">{{ $class->teacher?->name ?? '-' }}</span>
                        </p>

                        <p class="mt-2.5 text-sm text-ink-2 leading-6 line-clamp-2">
                            {{ $class->description }}
                        </p>

                        @if ($class->schedules->isNotEmpty())
                            <div class="mt-4 space-y-1 border-t border-line pt-3 text-xs text-ink-2">
                                @foreach ($class->schedules->take(2) as $schedule)
                                    <div class="flex items-center justify-between gap-2">
                                        <span>{{ $schedule->day_of_week->label() }}</span>
                                        <span class="tabular-nums text-ink-3">{{ $schedule->time_range }} &middot; {{ $schedule->room }}</span>
                                    </div>
                                @endforeach
                                @if ($class->schedules->count() > 2)
                                    <p class="text-[11px] text-ink-3">+{{ $class->schedules->count() - 2 }} jadwal lainnya</p>
                                @endif
                            </div>
                        @else
                            <p class="mt-4 border-t border-line pt-3 text-xs text-ink-3">Jadwal sedang disusun.</p>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4">
                        <span class="text-xs text-ink-2 tabular-nums">
                            Kuota {{ $class->approved_enrollments_count }} / {{ $class->capacity }}
                        </span>

                        <x-button :href="route('student.classes.show', $class)" variant="secondary" size="sm">
                            Lihat Detail
                        </x-button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($classes->hasPages())
            <div class="mt-5 rounded-lg border border-line bg-surface px-4 py-3">
                {{ $classes->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>
