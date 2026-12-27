<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const TABS = [
        'students' => 'Data Siswa',
        'teachers' => 'Data Guru',
        'classes' => 'Kelas & Pendaftaran',
        'schedules' => 'Jadwal Pembelajaran',
        'assessments' => 'Nilai & Evaluasi',
    ];

    public function index(Request $request): View
    {
        $tab = $this->resolveTab($request);
        $report = $this->buildReport($tab, $request);

        $periods = Schedule::query()
            ->select('period')
            ->union(Assessment::query()->select('period'))
            ->orderBy('period')
            ->pluck('period', 'period');

        return view('admin.reports.index', [
            'tabs' => self::TABS,
            'activeTab' => $tab,
            'report' => $report,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'classes' => DanceClass::query()->orderBy('name')->pluck('name', 'id'),
            'periods' => $periods,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $tab = $this->resolveTab($request);
        $report = $this->buildReport($tab, $request);
        $filename = sprintf('laporan-%s-%s.csv', $tab, now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $report['headers']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveTab(Request $request): string
    {
        $tab = (string) $request->query('tab', 'students');

        return array_key_exists($tab, self::TABS) ? $tab : 'students';
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function buildReport(string $tab, Request $request): array
    {
        return match ($tab) {
            'students' => $this->studentsReport($request),
            'teachers' => $this->teachersReport(),
            'classes' => $this->classesReport($request),
            'schedules' => $this->schedulesReport($request),
            'assessments' => $this->assessmentsReport($request),
        };
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function studentsReport(Request $request): array
    {
        $students = User::query()
            ->role(UserRole::Student)
            ->with('studentProfile')
            ->withCount([
                'enrollments as approved_count' => fn ($query) => $query->where('status', EnrollmentStatus::Approved->value),
            ])
            ->when($request->filled('dance_class_id'), function ($query) use ($request): void {
                $query->whereHas('enrollments', fn ($q) => $q
                    ->where('dance_class_id', $request->query('dance_class_id'))
                    ->where('status', EnrollmentStatus::Approved->value));
            })
            ->when($request->filled('category_id'), function ($query) use ($request): void {
                $query->whereHas('enrollments', fn ($q) => $q
                    ->where('status', EnrollmentStatus::Approved->value)
                    ->whereHas('danceClass', fn ($cq) => $cq->where('category_id', $request->query('category_id'))));
            })
            ->orderBy('name')
            ->get();

        return [
            'title' => 'Laporan Data Siswa',
            'headers' => ['Nama Siswa', 'Email', 'Telepon', 'Tanggal Lahir', 'Kelas Aktif', 'Status'],
            'rows' => $students->map(fn (User $student): array => [
                $student->name,
                $student->email,
                $student->phone ?: '-',
                $student->studentProfile?->date_of_birth?->format('d/m/Y') ?? '-',
                (int) $student->approved_count,
                $student->is_active ? 'Aktif' : 'Nonaktif',
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function teachersReport(): array
    {
        $teachers = User::query()
            ->role(UserRole::Teacher)
            ->with([
                'teacherProfile',
                'taughtClasses' => fn ($query) => $query->withCount('approvedEnrollments'),
            ])
            ->orderBy('name')
            ->get();

        return [
            'title' => 'Laporan Data Guru',
            'headers' => ['Nama Guru', 'Email', 'Telepon', 'Spesialisasi', 'Kelas Diampu', 'Total Siswa', 'Izin Nilai', 'Status'],
            'rows' => $teachers->map(fn (User $teacher): array => [
                $teacher->name,
                $teacher->email,
                $teacher->phone ?: '-',
                $teacher->teacherProfile?->specialization ?: '-',
                $teacher->taughtClasses->count(),
                (int) $teacher->taughtClasses->sum('approved_enrollments_count'),
                $teacher->teacherProfile?->can_input_grades ? 'Diizinkan' : 'Nonaktif',
                $teacher->is_active ? 'Aktif' : 'Nonaktif',
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function classesReport(Request $request): array
    {
        $classes = DanceClass::query()
            ->with(['category', 'teacher'])
            ->withCount([
                'enrollments as pending_count' => fn ($q) => $q->where('status', EnrollmentStatus::Pending->value),
                'enrollments as approved_count' => fn ($q) => $q->where('status', EnrollmentStatus::Approved->value),
                'enrollments as rejected_count' => fn ($q) => $q->where('status', EnrollmentStatus::Rejected->value),
            ])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->query('category_id')))
            ->when($request->filled('dance_class_id'), fn ($q) => $q->whereKey($request->query('dance_class_id')))
            ->orderBy('name')
            ->get();

        return [
            'title' => 'Laporan Kelas & Pendaftaran',
            'headers' => ['Nama Kelas', 'Kategori', 'Guru Pengajar', 'Kapasitas', 'Disetujui', 'Menunggu', 'Ditolak', 'Status'],
            'rows' => $classes->map(fn (DanceClass $class): array => [
                $class->name,
                $class->category?->name ?? '-',
                $class->teacher?->name ?? '-',
                $class->capacity,
                (int) $class->approved_count,
                (int) $class->pending_count,
                (int) $class->rejected_count,
                $class->status->label(),
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function schedulesReport(Request $request): array
    {
        $schedules = Schedule::query()
            ->with(['danceClass.category', 'danceClass.teacher'])
            ->whereHas('danceClass')
            ->when($request->filled('period'), fn ($q) => $q->where('period', $request->query('period')))
            ->when($request->filled('dance_class_id'), fn ($q) => $q->where('dance_class_id', $request->query('dance_class_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas('danceClass', fn ($cq) => $cq->where('category_id', $request->query('category_id'))))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return [
            'title' => 'Laporan Jadwal Pembelajaran',
            'headers' => ['Hari', 'Jam', 'Kelas', 'Kategori', 'Guru Pengajar', 'Ruangan', 'Periode'],
            'rows' => $schedules->map(fn (Schedule $schedule): array => [
                $schedule->day_of_week->label(),
                $schedule->time_range,
                $schedule->danceClass?->name ?? '-',
                $schedule->danceClass?->category?->name ?? '-',
                $schedule->danceClass?->teacher?->name ?? '-',
                $schedule->room,
                $schedule->period,
            ])->all(),
        ];
    }

    /**
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    private function assessmentsReport(Request $request): array
    {
        $assessments = Assessment::query()
            ->with([
                'enrollment.student',
                'enrollment.danceClass.category',
                'creator',
                'updater',
            ])
            ->when($request->filled('period'), fn ($q) => $q->where('period', $request->query('period')))
            ->when($request->filled('dance_class_id'), fn ($q) => $q->whereHas('enrollment', fn ($eq) => $eq->where('dance_class_id', $request->query('dance_class_id'))))
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas('enrollment.danceClass', fn ($cq) => $cq->where('category_id', $request->query('category_id'))))
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->get();

        return [
            'title' => 'Laporan Nilai & Evaluasi Siswa',
            'headers' => ['Tanggal', 'Siswa', 'Kelas', 'Kategori', 'Periode', 'Skor', 'Predikat', 'Penilai'],
            'rows' => $assessments->map(fn (Assessment $assessment): array => [
                $assessment->assessment_date?->format('d/m/Y') ?? '-',
                $assessment->enrollment?->student?->name ?? '-',
                $assessment->enrollment?->danceClass?->name ?? '-',
                $assessment->enrollment?->danceClass?->category?->name ?? '-',
                $assessment->period,
                $assessment->score !== null ? number_format((float) $assessment->score, 2) : '-',
                $assessment->grade ? $assessment->grade->value.' - '.$assessment->grade->label() : '-',
                ($assessment->updater ?? $assessment->creator)?->name ?? '-',
            ])->all(),
        ];
    }
}
