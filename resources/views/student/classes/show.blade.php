@use('App\Enums\ClassStatus')
@use('App\Enums\EnrollmentStatus')

@php
    $enrollmentErrors = $errors->getBag('enrollment');
    $hasEnrollmentErrors = $enrollmentErrors->isNotEmpty();
    $isFull = $danceClass->remaining_capacity <= 0;
    $isClosed = $danceClass->status !== ClassStatus::Open;
    $canEnroll = ! $activeEnrollment && ! $isClosed && ! $isFull;
@endphp

<x-layouts.app
    :title="$danceClass->name"
    :breadcrumbs="[
        ['label' => 'Home', 'url' => route('student.dashboard')],
        ['label' => 'Daftar Kelas', 'url' => route('student.classes.index')],
        ['label' => $danceClass->name],
    ]"
>
    <x-page-header
        :title="$danceClass->name"
        :description="$danceClass->category ? 'Kategori '.$danceClass->category->name.($danceClass->category->age_range ? ' ('.$danceClass->category->age_range.')' : '') : null"
    />

    <div class="grid gap-5 lg:grid-cols-3 lg:items-start">
        {{-- Left Column: Detail, Teacher, Schedules --}}
        <div class="space-y-5 lg:col-span-2">
            <x-card title="Deskripsi Kelas">
                <p class="text-sm text-ink-2 leading-6 whitespace-pre-line">{{ $danceClass->description }}</p>
            </x-card>

            <x-card title="Guru Pengajar">
                <div class="space-y-2 text-sm">
                    <p class="font-medium text-ink">{{ $danceClass->teacher?->name ?? '-' }}</p>
                    @if ($danceClass->teacher?->teacherProfile?->specialization)
                        <p class="text-xs text-brand font-medium">{{ $danceClass->teacher->teacherProfile->specialization }}</p>
                    @endif
                    @if ($danceClass->teacher?->teacherProfile?->bio)
                        <p class="text-sm text-ink-2 leading-6">{{ $danceClass->teacher->teacherProfile->bio }}</p>
                    @endif
                </div>
            </x-card>

            <x-card title="Jadwal Pembelajaran" :padded="false">
                @if ($danceClass->schedules->isEmpty())
                    <x-empty-state message="Jadwal pembelajaran untuk kelas ini belum ditambahkan." />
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
                                    <tr>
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
        </div>

        {{-- Right Column: Action Card --}}
        <div class="lg:col-span-1 lg:sticky lg:top-20">
            <x-card title="Pendaftaran Kelas">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-3">Kategori</dt>
                        <dd>
                            @if ($danceClass->category)
                                <x-badge variant="brand">{{ $danceClass->category->name }}</x-badge>
                            @else
                                -
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-3">Kapasitas Terisi</dt>
                        <dd class="font-medium text-ink tabular-nums">
                            {{ $danceClass->approved_enrollments_count }} / {{ $danceClass->capacity }} siswa
                        </dd>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-3">Sisa Kuota</dt>
                        <dd class="font-medium tabular-nums {{ $isFull ? 'text-danger-text' : 'text-ink' }}">
                            {{ $danceClass->remaining_capacity }} kursi
                        </dd>
                    </div>
                </dl>

                @if ($latestRejected && ! $activeEnrollment)
                    <div class="mt-4 rounded-md border border-danger-border bg-danger-bg px-3.5 py-2.5 text-xs text-danger-text">
                        <p class="font-medium">Pengajuan sebelumnya ditolak</p>
                        @if ($latestRejected->rejection_reason)
                            <p class="mt-1">{{ $latestRejected->rejection_reason }}</p>
                        @endif
                    </div>
                @endif

                <div class="mt-5 border-t border-line pt-4">
                    @if ($activeEnrollment?->status === EnrollmentStatus::Approved)
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-ink-3">Status Anda</span>
                                <x-badge variant="success">Sudah Terdaftar</x-badge>
                            </div>
                            <p class="text-xs text-ink-2 leading-5">
                                Anda telah terdaftar aktif di kelas ini. Jadwal latihan dapat dipantau di menu Jadwal Tari.
                            </p>
                            <div class="grid grid-cols-2 gap-2">
                                <x-button :href="route('student.my-classes.index')" variant="secondary" size="sm" class="w-full">
                                    Kelas Saya
                                </x-button>
                                <x-button :href="route('student.schedules.index', ['dance_class_id' => $danceClass->id])" variant="secondary" size="sm" class="w-full">
                                    Jadwal Tari
                                </x-button>
                            </div>
                        </div>
                    @elseif ($activeEnrollment?->status === EnrollmentStatus::Pending)
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-ink-3">Status Anda</span>
                                <x-badge variant="warning">Menunggu Verifikasi</x-badge>
                            </div>
                            <p class="text-xs text-ink-2 leading-5">
                                Pengajuan pendaftaran Anda sedang diperiksa administrator.
                            </p>
                            <x-button :href="route('student.enrollments.index')" variant="secondary" class="w-full">
                                Lihat Status Pendaftaran
                            </x-button>
                        </div>
                    @elseif ($isClosed)
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-ink-3">Status Kelas</span>
                            <x-badge variant="neutral">Pendaftaran Ditutup</x-badge>
                        </div>
                    @elseif ($isFull)
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-ink-3">Status Kelas</span>
                            <x-badge variant="danger">Kuota Penuh</x-badge>
                        </div>
                    @else
                        <x-button
                            variant="primary"
                            size="lg"
                            class="w-full"
                            @click="$dispatch('open-modal', 'submit-enrollment-modal')"
                        >
                            Ajukan Pendaftaran
                        </x-button>
                    @endif
                </div>
            </x-card>
        </div>
    </div>

    {{-- Modal Pengajuan Pendaftaran --}}
    @if ($canEnroll)
        <x-modal
            name="submit-enrollment-modal"
            title="Ajukan Pendaftaran Kelas"
            max-width="md"
            :show="$hasEnrollmentErrors"
        >
            <form id="submit-enrollment-form" method="POST" action="{{ route('student.enrollments.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="dance_class_id" value="{{ $danceClass->id }}">

                <div class="rounded-md border border-line bg-canvas p-3.5 text-sm space-y-1">
                    <p class="font-medium text-ink">{{ $danceClass->name }}</p>
                    <p class="text-xs text-ink-2">
                        {{ $danceClass->category?->name ?? '-' }} &middot; Pengajar: {{ $danceClass->teacher?->name ?? '-' }}
                    </p>
                    <p class="text-xs text-ink-3 tabular-nums">
                        Sisa kuota saat ini: {{ $danceClass->remaining_capacity }} dari {{ $danceClass->capacity }} kursi
                    </p>
                </div>

                <x-form.textarea
                    name="student_note"
                    label="Catatan untuk admin (opsional)"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: pengalaman tari sebelumnya atau catatan khusus lainnya..."
                    bag="enrollment"
                />
            </form>

            <x-slot:footer>
                <x-button variant="secondary" @click="$dispatch('close-modal', 'submit-enrollment-modal')">Batal</x-button>
                <x-button type="submit" form="submit-enrollment-form" variant="primary">Kirim Pendaftaran</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
</x-layouts.app>
