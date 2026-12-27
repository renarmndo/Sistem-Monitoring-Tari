@php
    use Illuminate\Support\Facades\Route;
@endphp

<x-layouts.app
    title="Kelas Saya"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('student.dashboard')],
        ['label' => 'Kelas Saya'],
    ]"
>
    <x-page-header
        title="Kelas Saya"
        description="Daftar kelas tari aktif yang sedang Anda ikuti."
    >
        <x-slot:actions>
            <x-button :href="route('student.classes.index')" variant="secondary">Daftar Kelas Lainnya</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($enrollments->isEmpty())
        <x-card :padded="false">
            <x-empty-state message="Anda belum mengikuti kelas tari aktif. Ajukan pendaftaran terlebih dahulu di Daftar Kelas.">
                <x-slot:action>
                    <x-button :href="route('student.classes.index')" variant="primary">Lihat Daftar Kelas</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($enrollments as $enrollment)
                @php
                    $class = $enrollment->danceClass;
                    $assessmentsUrl = Route::has('student.assessments.index')
                        ? route('student.assessments.index', ['dance_class_id' => $class->id])
                        : '#';
                @endphp
                <article class="flex h-full flex-col justify-between rounded-lg border border-line bg-surface p-5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            @if ($class->category)
                                <x-badge variant="brand">{{ $class->category->name }}</x-badge>
                            @endif
                            <x-badge variant="success">Aktif</x-badge>
                        </div>

                        <h2 class="mt-3 text-base font-semibold text-ink">{{ $class->name }}</h2>
                        <p class="mt-1 text-xs text-ink-3">
                            Guru pengajar: <span class="text-ink-2">{{ $class->teacher?->name ?? '-' }}</span>
                        </p>

                        @if ($class->schedules->isNotEmpty())
                            <div class="mt-4 space-y-1.5 border-t border-line pt-3 text-xs text-ink-2">
                                @foreach ($class->schedules->take(3) as $schedule)
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-medium text-ink">{{ $schedule->day_of_week->label() }}</span>
                                        <span class="tabular-nums text-ink-3">{{ $schedule->time_range }} &middot; {{ $schedule->room }}</span>
                                    </div>
                                @endforeach
                                @if ($class->schedules->count() > 3)
                                    <p class="text-[11px] text-ink-3">+{{ $class->schedules->count() - 3 }} jadwal lainnya</p>
                                @endif
                            </div>
                        @else
                            <p class="mt-4 border-t border-line pt-3 text-xs text-ink-3">Jadwal pembelajaran belum tersedia.</p>
                        @endif
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-4">
                        <span class="text-xs text-ink-3 tabular-nums">
                            Bergabung {{ $enrollment->verified_at?->format('d/m/Y') ?? '-' }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            <x-button
                                :href="route('student.schedules.index', ['dance_class_id' => $class->id])"
                                variant="secondary"
                                size="sm"
                            >
                                Jadwal
                            </x-button>
                            <x-button :href="$assessmentsUrl" variant="secondary" size="sm">
                                Nilai
                            </x-button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($enrollments->hasPages())
            <div class="mt-5 rounded-lg border border-line bg-surface px-4 py-3">
                {{ $enrollments->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>
