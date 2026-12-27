@php
    $user = auth()->user();
    $academyName = $academySettings['academy_name'] ?? config('app.name', 'Akademi Tari');
    $tagline = $academySettings['academy_tagline'] ?? 'Pembelajaran & Monitoring Kemampuan Tari Terstruktur';
    $description = $academySettings['academy_description'] ?? '';
    $hours = $academySettings['academy_hours'] ?? '-';
    $activePeriod = $academySettings['active_period'] ?? 'Semester Ganjil 2026/2027';

    $categoryImage = static function (?string $slug): string {
        return match ($slug) {
            'kids' => asset('images/landing/program-kids.jpg'),
            'teen' => asset('images/landing/program-teen.jpg'),
            'adult' => asset('images/landing/program-adult.jpg'),
            default => asset('images/landing/hero-studio.jpg'),
        };
    };
@endphp

<x-layouts.public :title="$academyName">
    {{-- Full-Bleed Luxury Photographic Hero Section --}}
    <section class="relative overflow-hidden bg-[#151013]">
        <img
            src="{{ asset('images/landing/hero-studio.jpg') }}"
            alt="Studio latihan {{ $academyName }}"
            class="hero-ken-burns absolute inset-0 h-full w-full object-cover object-center opacity-60"
        >
        <div
            class="absolute inset-0 bg-gradient-to-r from-[#140F12]/94 via-[#171115]/72 to-[#140F12]/25"
            aria-hidden="true"
        ></div>
        <div
            class="absolute inset-0 bg-gradient-to-t from-[#140F12]/80 via-transparent to-[#140F12]/20"
            aria-hidden="true"
        ></div>

        <div class="relative mx-auto flex min-h-[76vh] w-full max-w-[1440px] flex-col justify-between px-5 pt-14 pb-10 sm:px-8 sm:pt-20 sm:pb-14 lg:min-h-[82vh] lg:px-12 lg:pt-24 lg:pb-16 xl:px-16">
            <div class="my-auto max-w-2xl py-4">
                <div class="hero-reveal flex items-center gap-3" style="--enter-delay: 40ms;">
                    <span class="h-px w-8 bg-[#E3B4C5]/80" aria-hidden="true"></span>
                    <p class="text-xs font-medium tracking-wide text-[#F3D9E3]">
                        {{ $activePeriod }}
                    </p>
                </div>

                <h1
                    class="hero-reveal mt-5 text-3xl font-semibold tracking-tight text-white leading-[1.12] sm:text-5xl lg:text-[54px]"
                    style="--enter-delay: 120ms;"
                >
                    {{ $tagline }}
                </h1>

                <p
                    class="hero-reveal mt-5 max-w-xl text-sm text-zinc-200/95 leading-7 sm:text-base sm:leading-7"
                    style="--enter-delay: 200ms;"
                >
                    {{ $description }}
                </p>

                <div
                    class="hero-reveal mt-8 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:gap-3"
                    style="--enter-delay: 280ms;"
                >
                    @if ($user)
                        <x-button :href="route($user->role->dashboardRoute())" variant="primary" size="lg" class="tactile-btn w-full shadow-[0_10px_28px_-10px_rgba(122,28,64,0.85)] sm:w-auto">
                            Buka Dashboard
                        </x-button>
                    @else
                        <x-button :href="route('register')" variant="primary" size="lg" class="tactile-btn w-full shadow-[0_10px_28px_-10px_rgba(122,28,64,0.85)] sm:w-auto">
                            Daftar Sekarang
                        </x-button>
                    @endif

                    <a
                        href="#kelas"
                        class="tactile-btn inline-flex h-10 w-full items-center justify-center rounded-md border border-white/30 bg-white/10 px-5 text-sm font-medium text-white backdrop-blur-sm hover:bg-white/20 sm:w-auto"
                    >
                        Jelajahi Kelas
                    </a>
                </div>
            </div>

            {{-- Bottom Studio Credentials Bar + Subtle Scroll Cue --}}
            <div class="hero-reveal mt-10 flex flex-col gap-6 lg:mt-14 lg:flex-row lg:items-end lg:justify-between" style="--enter-delay: 360ms;">
                <div
                    x-data="{
                        c1: {{ (int) $stats['open_classes'] }},
                        c2: {{ (int) $stats['active_teachers'] }},
                        c3: {{ (int) $stats['active_categories'] }},
                        animateCount(prop, target) {
                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || target <= 0) {
                                this[prop] = target;
                                return;
                            }
                            const duration = 650;
                            const start = performance.now();
                            const step = (now) => {
                                const p = Math.min((now - start) / duration, 1);
                                const eased = 1 - Math.pow(1 - p, 3);
                                this[prop] = Math.round(eased * target);
                                if (p < 1) requestAnimationFrame(step);
                            };
                            requestAnimationFrame(step);
                        }
                    }"
                    x-init="
                        animateCount('c1', {{ (int) $stats['open_classes'] }});
                        animateCount('c2', {{ (int) $stats['active_teachers'] }});
                        animateCount('c3', {{ (int) $stats['active_categories'] }});
                    "
                    class="grid flex-1 grid-cols-2 gap-px overflow-hidden rounded-lg border border-white/15 bg-white/15 backdrop-blur-md lg:grid-cols-4"
                >
                    <div class="bg-[#181216]/80 px-4 py-4 sm:px-5">
                        <p class="text-xs text-zinc-400">Kelas Dibuka</p>
                        <p class="mt-1 text-2xl font-semibold text-white tabular-nums" x-text="c1">{{ $stats['open_classes'] }}</p>
                    </div>
                    <div class="bg-[#181216]/80 px-4 py-4 sm:px-5">
                        <p class="text-xs text-zinc-400">Pengajar Aktif</p>
                        <p class="mt-1 text-2xl font-semibold text-white tabular-nums" x-text="c2">{{ $stats['active_teachers'] }}</p>
                    </div>
                    <div class="bg-[#181216]/80 px-4 py-4 sm:px-5">
                        <p class="text-xs text-zinc-400">Kelompok Usia</p>
                        <p class="mt-1 text-2xl font-semibold text-white tabular-nums" x-text="c3">{{ $stats['active_categories'] }}</p>
                    </div>
                    <div class="bg-[#181216]/80 px-4 py-4 sm:px-5">
                        <p class="text-xs text-zinc-400">Jam Studio</p>
                        <p class="mt-1.5 text-xs font-medium text-zinc-100 leading-5 sm:text-sm">{{ $hours }}</p>
                    </div>
                </div>

                <a
                    href="#program"
                    class="hidden lg:inline-flex items-center gap-2.5 pb-1 text-xs text-zinc-300 hover:text-white transition-colors shrink-0"
                >
                    <span class="scroll-cue-line block h-7 w-px bg-white/70" aria-hidden="true"></span>
                    <span>Gulir untuk jelajahi</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Section Kategori Program (Warm Soft Alabaster Gallery) --}}
    <section id="program" class="border-b border-line bg-[#FAF8F9]">
        <div class="mx-auto w-full max-w-[1440px] px-5 py-14 sm:px-8 sm:py-20 lg:px-12 lg:py-24 xl:px-16">
            <div data-reveal class="max-w-2xl">
                <p class="text-xs font-medium text-brand">Program Akademi</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                    Kurikulum terarah untuk setiap tahap usia
                </h2>
                <p class="mt-2.5 text-sm text-ink-2 leading-6">
                    Setiap kelas dirancang khusus mengikuti postur, musikalitas, dan target perkembangan peserta dalam suasana studio yang tenang dan kondusif.
                </p>
            </div>

            <div class="mt-9 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $index => $category)
                    <article
                        data-reveal
                        style="--reveal-delay: {{ $index * 90 }}ms;"
                        class="luxury-card group flex flex-col overflow-hidden rounded-lg border border-line bg-surface"
                    >
                        <div class="relative aspect-[4/3] overflow-hidden bg-neutral-bg">
                            <img
                                src="{{ $categoryImage($category->slug) }}"
                                alt="Program tari {{ $category->name }}"
                                class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.05]"
                                loading="lazy"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-[#161114]/45 via-transparent to-transparent opacity-80 transition-opacity duration-300 group-hover:opacity-60" aria-hidden="true"></div>
                            @if ($category->age_range)
                                <span class="absolute top-3 left-3 rounded border border-white/25 bg-[#181417]/75 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm">
                                    {{ $category->age_range }}
                                </span>
                            @endif
                            <span class="absolute bottom-3 right-3 rounded bg-surface/92 px-2.5 py-0.5 text-xs font-medium text-ink tabular-nums backdrop-blur-xs">
                                {{ $category->open_classes_count }} kelas dibuka
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                            <div>
                                <h3 class="text-lg font-semibold text-ink">{{ $category->name }}</h3>
                                <p class="mt-2 text-sm text-ink-2 leading-6">
                                    {{ $category->description ?: 'Program pembelajaran tari terstruktur bersama pengajar berpengalaman.' }}
                                </p>
                            </div>

                            <div class="mt-5 border-t border-line pt-4">
                                <a
                                    href="{{ route('public.landing', ['category' => $category->slug]) }}#kelas"
                                    class="link-sweep inline-block text-sm font-medium text-brand hover:text-brand-hover"
                                >
                                    Lihat kelas {{ $category->name }}
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section Interactive Alur & Standar Pembelajaran --}}
    <section id="standar" class="border-b border-line bg-surface">
        <div
            x-data="{
                activeStep: 1,
                steps: {
                    1: {
                        img: @js(asset('images/landing/program-kids.jpg')),
                        caption: 'Pemilihan kelas terarah sesuai usia, kuota transparan, dan jadwal studio yang jelas.'
                    },
                    2: {
                        img: @js(asset('images/landing/program-teen.jpg')),
                        caption: 'Sesi latihan terjadwal rapi dengan sinkronisasi otomatis di panel siswa dan pengajar.'
                    },
                    3: {
                        img: @js(asset('images/landing/program-adult.jpg')),
                        caption: 'Evaluasi perkembangan teknik dan nilai berkala yang selalu dapat dipantau kapan saja.'
                    }
                }
            }"
            class="mx-auto grid w-full max-w-[1440px] gap-8 px-5 py-14 sm:px-8 sm:py-20 lg:grid-cols-12 lg:items-center lg:gap-12 lg:px-12 lg:py-24 xl:px-16"
        >
            <div data-reveal class="lg:col-span-6">
                <div class="relative overflow-hidden rounded-lg border border-line bg-canvas">
                    <div class="relative aspect-[4/3] w-full overflow-hidden">
                        <template x-for="(item, key) in steps" :key="key">
                            <img
                                :src="item.img"
                                :alt="item.caption"
                                x-show="activeStep === Number(key)"
                                x-transition:enter="transition ease-out duration-500"
                                x-transition:enter-start="opacity-0 scale-[1.02]"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-300"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="absolute inset-0 h-full w-full object-cover"
                            >
                        </template>
                        <div class="absolute inset-0 bg-gradient-to-t from-[#161114]/70 via-transparent to-transparent" aria-hidden="true"></div>
                        <p
                            class="absolute inset-x-4 bottom-4 text-xs text-zinc-100 leading-5 sm:inset-x-5 sm:bottom-5 sm:text-sm"
                            x-text="steps[activeStep].caption"
                        ></p>
                    </div>
                </div>
            </div>

            <div data-reveal style="--reveal-delay: 100ms;" class="lg:col-span-6">
                <p class="text-xs font-medium text-brand">Standar Pembelajaran</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                    Dari pendaftaran kelas hingga evaluasi perkembangan dalam satu sistem
                </h2>
                <p class="mt-3 text-sm text-ink-2 leading-6">
                    Klik setiap tahapan di bawah untuk melihat bagaimana pengalaman belajar di {{ $academyName }} berjalan rapi dari awal hingga akhir semester.
                </p>

                <div class="mt-7 space-y-2.5">
                    <button
                        type="button"
                        @click="activeStep = 1"
                        :class="activeStep === 1 ? 'border-brand/40 bg-brand-tint/70' : 'border-line bg-surface hover:bg-[#FAFAFA]'"
                        class="w-full rounded-lg border px-4 py-4 text-left transition-all duration-200 cursor-pointer"
                    >
                        <div class="flex items-start gap-3.5">
                            <span
                                :class="activeStep === 1 ? 'text-brand' : 'text-ink-3'"
                                class="pt-0.5 text-xs font-semibold tabular-nums"
                            >01</span>
                            <div>
                                <h3 class="text-sm font-semibold text-ink">Pilih Kelas &amp; Jadwal Sesuai Minat</h3>
                                <p class="mt-1 text-sm text-ink-2 leading-6">
                                    Lihat deskripsi materi, profil pengajar, sisa kuota, dan jadwal studio sebelum mengajukan pendaftaran.
                                </p>
                            </div>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="activeStep = 2"
                        :class="activeStep === 2 ? 'border-brand/40 bg-brand-tint/70' : 'border-line bg-surface hover:bg-[#FAFAFA]'"
                        class="w-full rounded-lg border px-4 py-4 text-left transition-all duration-200 cursor-pointer"
                    >
                        <div class="flex items-start gap-3.5">
                            <span
                                :class="activeStep === 2 ? 'text-brand' : 'text-ink-3'"
                                class="pt-0.5 text-xs font-semibold tabular-nums"
                            >02</span>
                            <div>
                                <h3 class="text-sm font-semibold text-ink">Latihan Terjadwal Tanpa Bentrok</h3>
                                <p class="mt-1 text-sm text-ink-2 leading-6">
                                    Setelah pendaftaran disetujui, kelas dan jadwal studio otomatis tersinkron di panel siswa dan pengajar.
                                </p>
                            </div>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="activeStep = 3"
                        :class="activeStep === 3 ? 'border-brand/40 bg-brand-tint/70' : 'border-line bg-surface hover:bg-[#FAFAFA]'"
                        class="w-full rounded-lg border px-4 py-4 text-left transition-all duration-200 cursor-pointer"
                    >
                        <div class="flex items-start gap-3.5">
                            <span
                                :class="activeStep === 3 ? 'text-brand' : 'text-ink-3'"
                                class="pt-0.5 text-xs font-semibold tabular-nums"
                            >03</span>
                            <div>
                                <h3 class="text-sm font-semibold text-ink">Nilai &amp; Catatan Evaluasi Berkala</h3>
                                <p class="mt-1 text-sm text-ink-2 leading-6">
                                    Pantau perkembangan teknik, predikat penilaian, serta arahan latihan langsung dari pengajar.
                                </p>
                            </div>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Katalog Kelas Unggulan --}}
    <section id="kelas" class="border-b border-line bg-[#FAF8F9]">
        <div class="mx-auto w-full max-w-[1440px] px-5 py-14 sm:px-8 sm:py-20 lg:px-12 lg:py-24 xl:px-16">
            <div data-reveal class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-medium text-brand">Katalog Kelas</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        Daftar Kelas Tari Tersedia
                    </h2>
                    <p class="mt-1.5 text-sm text-ink-2">
                        Pilih kelas sesuai kategori dan jadwal latihan yang sesuai untuk Anda.
                    </p>
                </div>

                {{-- Filter Kategori --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    <a
                        href="{{ route('public.landing') }}#kelas"
                        @class([
                            'tactile-btn inline-flex h-8 sm:h-9 items-center rounded-md border px-3.5 text-xs font-medium',
                            'border-brand bg-brand text-white' => blank($activeCategorySlug),
                            'border-line-strong bg-surface text-ink-2 hover:bg-neutral-bg hover:text-ink' => filled($activeCategorySlug),
                        ])
                    >
                        Semua
                    </a>

                    @foreach ($categories as $category)
                        <a
                            href="{{ route('public.landing', ['category' => $category->slug]) }}#kelas"
                            @class([
                                'tactile-btn inline-flex h-8 sm:h-9 items-center rounded-md border px-3.5 text-xs font-medium',
                                'border-brand bg-brand text-white' => $activeCategorySlug === $category->slug,
                                'border-line-strong bg-surface text-ink-2 hover:bg-neutral-bg hover:text-ink' => $activeCategorySlug !== $category->slug,
                            ])
                        >
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($classes->isEmpty())
                <div class="mt-8 rounded-lg border border-line bg-surface">
                    <x-empty-state message="Belum ada kelas terbuka untuk kategori yang dipilih.">
                        @if (filled($activeCategorySlug))
                            <x-slot:action>
                                <x-button :href="route('public.landing').'#kelas'" variant="secondary" class="tactile-btn">
                                    Lihat semua kategori
                                </x-button>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <div class="mt-9 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($classes as $index => $class)
                        @php
                            $isFull = $class->remaining_capacity <= 0;
                            $fillPercent = $class->capacity > 0
                                ? min(100, (int) round(($class->approved_enrollments_count / $class->capacity) * 100))
                                : 0;
                            $detailUrl = $user && $user->isStudent()
                                ? route('student.classes.show', $class)
                                : route('register');
                        @endphp
                        <article
                            data-reveal
                            style="--reveal-delay: {{ ($index % 3) * 80 }}ms;"
                            class="luxury-card group flex flex-col overflow-hidden rounded-lg border border-line bg-surface"
                        >
                            <div class="relative aspect-[16/10] overflow-hidden bg-neutral-bg">
                                <img
                                    src="{{ $categoryImage($class->category?->slug) }}"
                                    alt="{{ $class->name }}"
                                    class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.05]"
                                    loading="lazy"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-[#161114]/35 via-transparent to-transparent" aria-hidden="true"></div>
                                <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                                    @if ($class->category)
                                        <span class="rounded bg-[#181417]/75 px-2.5 py-0.5 text-xs font-medium text-white backdrop-blur-sm">
                                            {{ $class->category->name }}
                                        </span>
                                    @endif

                                    <x-badge :variant="$isFull ? 'danger' : 'success'">
                                        {{ $isFull ? 'Penuh' : 'Dibuka' }}
                                    </x-badge>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col justify-between p-5">
                                <div>
                                    <h3 class="text-base font-semibold text-ink group-hover:text-brand transition-colors">
                                        {{ $class->name }}
                                    </h3>
                                    <p class="mt-1 text-xs text-ink-3">
                                        Pengajar: <span class="font-medium text-ink-2">{{ $class->teacher?->name ?? '-' }}</span>
                                    </p>

                                    <p class="mt-3 text-sm text-ink-2 leading-6 line-clamp-2">
                                        {{ $class->description }}
                                    </p>

                                    @if ($class->schedules->isNotEmpty())
                                        <div class="mt-4 space-y-1.5 border-t border-line pt-3 text-xs text-ink-2">
                                            @foreach ($class->schedules->take(2) as $schedule)
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-medium text-ink">{{ $schedule->day_of_week->label() }}</span>
                                                    <span class="tabular-nums text-ink-3 text-right">{{ $schedule->time_range }} &middot; {{ $schedule->room }}</span>
                                                </div>
                                            @endforeach
                                            @if ($class->schedules->count() > 2)
                                                <p class="text-[11px] text-ink-3">+{{ $class->schedules->count() - 2 }} jadwal lainnya</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-5 border-t border-line pt-4">
                                    <div class="flex items-center justify-between text-xs text-ink-2 tabular-nums">
                                        <span>Kuota terisi</span>
                                        <span class="font-medium text-ink">{{ $class->approved_enrollments_count }} / {{ $class->capacity }}</span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-neutral-bg">
                                        <div class="h-full rounded-full bg-brand transition-all duration-500" style="width: {{ $fillPercent }}%"></div>
                                    </div>

                                    <div class="mt-4">
                                        <x-button :href="$detailUrl" variant="secondary" size="md" class="tactile-btn w-full group-hover:border-brand/40 group-hover:text-brand">
                                            {{ $user && $user->isStudent() ? 'Lihat Detail Kelas' : 'Daftar Kelas Ini' }}
                                        </x-button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Section Tim Pengajar --}}
    @if ($teachers->isNotEmpty())
        <section id="pengajar" class="border-b border-line bg-surface">
            <div class="mx-auto w-full max-w-[1440px] px-5 py-14 sm:px-8 sm:py-20 lg:px-12 lg:py-24 xl:px-16">
                <div data-reveal class="max-w-2xl">
                    <p class="text-xs font-medium text-brand">Tim Pengajar</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        Dibimbing langsung oleh praktisi dan koreografer berpengalaman
                    </h2>
                    <p class="mt-2 text-sm text-ink-2 leading-6">
                        Pengajar berdedikasi yang mendampingi latihan teknik, ekspresi, dan perkembangan tiap peserta secara konsisten.
                    </p>
                </div>

                <div class="mt-9 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($teachers as $index => $teacher)
                        <div
                            data-reveal
                            style="--reveal-delay: {{ $index * 90 }}ms;"
                            class="luxury-card rounded-lg border border-line bg-[#FAF8F9] p-5 sm:p-6"
                        >
                            <div class="flex items-center gap-3.5">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-[#EED3DE] bg-brand-tint text-sm font-semibold text-brand">
                                    {{ strtoupper(mb_substr($teacher->name, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="truncate text-base font-semibold text-ink">{{ $teacher->name }}</h3>
                                    <p class="truncate text-xs font-medium text-brand">
                                        {{ $teacher->teacherProfile?->specialization ?: 'Pengajar Tari' }}
                                    </p>
                                </div>
                            </div>

                            <p class="mt-4 text-sm text-ink-2 leading-6">
                                {{ $teacher->teacherProfile?->bio ?: 'Membimbing siswa secara terstruktur sesuai kurikulum akademi.' }}
                            </p>

                            <p class="mt-4 border-t border-line pt-3 text-xs text-ink-3 tabular-nums">
                                Mengampu {{ $teacher->taught_classes_count }} kelas aktif
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Closing Prestige CTA Band --}}
    <section class="relative overflow-hidden bg-[#4E1028] text-white">
        <div
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_80%_20%,rgba(255,220,234,0.16),transparent_55%)]"
            aria-hidden="true"
        ></div>

        <div data-reveal class="relative mx-auto flex w-full max-w-[1440px] flex-col gap-6 px-5 py-14 sm:px-8 sm:py-16 md:flex-row md:items-center md:justify-between lg:px-12 lg:py-20 xl:px-16">
            <div class="max-w-xl">
                <p class="text-xs font-medium text-[#F3D9E3]">Mulai Bersama {{ $academyName }}</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                    Siap memulai latihan tari yang terarah dan terukur?
                </h2>
                <p class="mt-2.5 text-sm text-white/80 leading-6">
                    Buat akun siswa dalam hitungan menit, pilih kelas yang tersedia, dan pantau seluruh jadwal serta evaluasi Anda langsung dari satu tempat.
                </p>
            </div>

            <div class="flex flex-col gap-2.5 shrink-0 sm:flex-row sm:items-center sm:gap-3">
                @if ($user)
                    <a
                        href="{{ route($user->role->dashboardRoute()) }}"
                        class="tactile-btn inline-flex h-10 w-full items-center justify-center rounded-md bg-white px-5 text-sm font-medium text-brand hover:bg-zinc-100 sm:w-auto"
                    >
                        Buka Dashboard
                    </a>
                @else
                    <a
                        href="{{ route('register') }}"
                        class="tactile-btn inline-flex h-10 w-full items-center justify-center rounded-md bg-white px-5 text-sm font-medium text-brand hover:bg-zinc-100 sm:w-auto"
                    >
                        Daftar Siswa Baru
                    </a>
                    <a
                        href="{{ route('login') }}"
                        class="tactile-btn inline-flex h-10 w-full items-center justify-center rounded-md border border-white/35 px-5 text-sm font-medium text-white hover:bg-white/10 sm:w-auto"
                    >
                        Masuk ke Akun
                    </a>
                @endif
            </div>
        </div>
    </section>
</x-layouts.public>
