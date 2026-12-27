@php
    $rejectErrors = $errors->getBag('rejectEnrollment');
    $hasRejectErrors = $rejectErrors->isNotEmpty();
@endphp

{{-- Confirmation Modal: Approve Enrollment --}}
<x-modal name="approve-enrollment-modal" title="Setujui Pendaftaran?" max-width="md">
    <form id="approve-enrollment-form" method="POST" :action="approveItem.action" class="space-y-4">
        @csrf
        @method('PATCH')

        <p class="text-sm text-ink-2 leading-6">
            Pendaftaran siswa <span class="font-medium text-ink" x-text="approveItem.studentName"></span> pada kelas
            <span class="font-medium text-ink" x-text="approveItem.className"></span> akan disetujui dan langsung masuk ke daftar kelas aktif.
        </p>

        <div class="rounded-md border border-line bg-canvas p-3.5 text-sm space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs text-ink-3">Kapasitas terisi saat ini</span>
                <span class="font-medium text-ink tabular-nums" x-text="approveItem.occupancy"></span>
            </div>
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs text-ink-3">Sisa kuota aktual</span>
                <span class="font-medium text-ink tabular-nums" x-text="approveItem.remaining + ' kursi'"></span>
            </div>
        </div>
    </form>

    <x-slot:footer>
        <x-button variant="secondary" @click="$dispatch('close-modal', 'approve-enrollment-modal')">Batal</x-button>
        <x-button type="submit" form="approve-enrollment-form" variant="success">Setujui Pendaftaran</x-button>
    </x-slot:footer>
</x-modal>

{{-- Form Modal: Reject Enrollment --}}
<x-modal
    name="reject-enrollment-modal"
    title="Tolak Pendaftaran"
    max-width="md"
    :show="$hasRejectErrors"
>
    <form id="reject-enrollment-form" method="POST" :action="rejectItem.action" class="space-y-4">
        @csrf
        @method('PATCH')
        <input type="hidden" name="reject_enrollment_id" :value="rejectItem.id ?? ''">
        <input type="hidden" name="reject_student_name" :value="rejectItem.studentName">
        <input type="hidden" name="reject_class_name" :value="rejectItem.className">

        <div class="rounded-md border border-line bg-canvas p-3.5 text-sm">
            <p class="font-medium text-ink" x-text="rejectItem.studentName"></p>
            <p class="mt-0.5 text-xs text-ink-2" x-text="rejectItem.className"></p>
        </div>

        <x-form.textarea
            name="rejection_reason"
            label="Alasan penolakan"
            rows="3"
            required
            placeholder="Contoh: Usia belum sesuai kategori kelas atau kuota sudah penuh."
            hint="Alasan ini akan ditampilkan kepada siswa. Minimal 5 karakter."
            bag="rejectEnrollment"
        />
    </form>

    <x-slot:footer>
        <x-button variant="secondary" @click="$dispatch('close-modal', 'reject-enrollment-modal')">Batal</x-button>
        <x-button type="submit" form="reject-enrollment-form" variant="danger">Tolak Pendaftaran</x-button>
    </x-slot:footer>
</x-modal>

{{-- Detail Modal: Verified Enrollment Info --}}
<x-modal name="detail-enrollment-modal" title="Detail Verifikasi Pendaftaran" max-width="lg">
    <dl class="space-y-3 text-sm">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-xs text-ink-3">Nama Siswa</dt>
                <dd class="mt-0.5 font-medium text-ink" x-text="detailItem.studentName"></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-3">Kelas &amp; Kategori</dt>
                <dd class="mt-0.5 text-ink" x-text="detailItem.classLabel"></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-3">Tanggal Pengajuan</dt>
                <dd class="mt-0.5 text-ink-2 tabular-nums" x-text="detailItem.createdAt"></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-3">Status</dt>
                <dd class="mt-0.5 font-medium text-ink" x-text="detailItem.statusLabel"></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-3">Diverifikasi Oleh</dt>
                <dd class="mt-0.5 text-ink-2" x-text="detailItem.verifierName"></dd>
            </div>
            <div>
                <dt class="text-xs text-ink-3">Waktu Verifikasi</dt>
                <dd class="mt-0.5 text-ink-2 tabular-nums" x-text="detailItem.verifiedAt"></dd>
            </div>
        </div>

        <template x-if="detailItem.studentNote">
            <div class="border-t border-line pt-3">
                <dt class="text-xs text-ink-3">Catatan Siswa</dt>
                <dd class="mt-1 rounded-md border border-line bg-canvas px-3 py-2 text-sm text-ink-2" x-text="detailItem.studentNote"></dd>
            </div>
        </template>

        <template x-if="detailItem.rejectionReason">
            <div class="border-t border-line pt-3">
                <dt class="text-xs text-ink-3">Alasan Penolakan</dt>
                <dd class="mt-1 rounded-md border border-danger-border bg-danger-bg px-3 py-2 text-sm text-danger-text" x-text="detailItem.rejectionReason"></dd>
            </div>
        </template>
    </dl>

    <x-slot:footer>
        <x-button variant="secondary" @click="$dispatch('close-modal', 'detail-enrollment-modal')">Tutup</x-button>
    </x-slot:footer>
</x-modal>
