<?php

namespace Database\Seeders;

use App\Enums\ClassStatus;
use App\Enums\DayOfWeek;
use App\Enums\EnrollmentStatus;
use App\Enums\Grade;
use App\Enums\UserRole;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@akademitari.test')->first();
        $period = 'Semester Ganjil 2026/2027';

        $teachersData = [
            [
                'email' => 'guru1@akademitari.test',
                'name' => 'Sari Wulandari',
                'phone' => '081210000001',
                'specialization' => 'Ballet Klasik & Tari Anak',
                'bio' => 'Pengajar ballet bersertifikat dengan pengalaman lebih dari 9 tahun membimbing kelas anak dan remaja.',
                'can_input_grades' => true,
            ],
            [
                'email' => 'guru2@akademitari.test',
                'name' => 'Dimas Pratama',
                'phone' => '081210000002',
                'specialization' => 'Hip-Hop & Street Dance',
                'bio' => 'Koreografer street dance dan juri kompetisi tari remaja tingkat nasional.',
                'can_input_grades' => true,
            ],
            [
                'email' => 'guru3@akademitari.test',
                'name' => 'Lestari Handayani',
                'phone' => '081210000003',
                'specialization' => 'Tari Kontemporer & Tradisional',
                'bio' => 'Praktisi tari kontemporer dan tradisional Nusantara lulusan Institut Kesenian.',
                'can_input_grades' => true,
            ],
        ];

        $teachers = [];
        foreach ($teachersData as $item) {
            $user = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Teacher,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            TeacherProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialization' => $item['specialization'],
                    'bio' => $item['bio'],
                    'can_input_grades' => $item['can_input_grades'],
                ]
            );

            $teachers[$item['email']] = $user;
        }

        $studentsData = [
            ['email' => 'siswa1@akademitari.test', 'name' => 'Rina Putri', 'phone' => '081320000001', 'dob' => '2016-04-12', 'address' => 'Jakarta Selatan'],
            ['email' => 'siswa2@akademitari.test', 'name' => 'Bagas Mahendra', 'phone' => '081320000002', 'dob' => '2015-08-22', 'address' => 'Jakarta Timur'],
            ['email' => 'siswa3@akademitari.test', 'name' => 'Nadia Azzahra', 'phone' => '081320000003', 'dob' => '2011-02-15', 'address' => 'Depok'],
            ['email' => 'siswa4@akademitari.test', 'name' => 'Fajar Nugroho', 'phone' => '081320000004', 'dob' => '2010-11-03', 'address' => 'Jakarta Barat'],
            ['email' => 'siswa5@akademitari.test', 'name' => 'Clara Wijaya', 'phone' => '081320000005', 'dob' => '2003-06-19', 'address' => 'Tangerang Selatan'],
            ['email' => 'siswa6@akademitari.test', 'name' => 'Aditya Saputra', 'phone' => '081320000006', 'dob' => '2001-09-27', 'address' => 'Jakarta Pusat'],
            ['email' => 'siswa7@akademitari.test', 'name' => 'Kayla Ramadhani', 'phone' => '081320000007', 'dob' => '2017-01-30', 'address' => 'Bekasi'],
            ['email' => 'siswa8@akademitari.test', 'name' => 'Raka Firmansyah', 'phone' => '081320000008', 'dob' => '2012-07-08', 'address' => 'Jakarta Selatan'],
        ];

        $students = [];
        foreach ($studentsData as $item) {
            $user = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Student,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            StudentProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'date_of_birth' => $item['dob'],
                    'address' => $item['address'],
                ]
            );

            $students[$item['email']] = $user;
        }

        $kids = Category::query()->where('slug', 'kids')->firstOrFail();
        $teen = Category::query()->where('slug', 'teen')->firstOrFail();
        $adult = Category::query()->where('slug', 'adult')->firstOrFail();

        $classesData = [
            [
                'slug' => 'ballet-kids-pemula',
                'name' => 'Ballet Kids Pemula',
                'category_id' => $kids->id,
                'teacher_id' => $teachers['guru1@akademitari.test']->id,
                'description' => 'Pengenalan postur, kelenturan, keseimbangan, dan gerak dasar ballet untuk anak usia 5–12 tahun.',
                'capacity' => 12,
                'status' => ClassStatus::Open,
            ],
            [
                'slug' => 'tari-tradisional-kids',
                'name' => 'Tari Tradisional Kids',
                'category_id' => $kids->id,
                'teacher_id' => $teachers['guru3@akademitari.test']->id,
                'description' => 'Mempelajari gerak dasar tari Nusantara dengan pendekatan menyenangkan dan ramah anak.',
                'capacity' => 15,
                'status' => ClassStatus::Open,
            ],
            [
                'slug' => 'hip-hop-teen',
                'name' => 'Hip-Hop Teen',
                'category_id' => $teen->id,
                'teacher_id' => $teachers['guru2@akademitari.test']->id,
                'description' => 'Latihan groove, isolasi tubuh, footwork, dan koreografi hip-hop modern untuk remaja.',
                'capacity' => 15,
                'status' => ClassStatus::Open,
            ],
            [
                'slug' => 'ballet-teen-menengah',
                'name' => 'Ballet Teen Menengah',
                'category_id' => $teen->id,
                'teacher_id' => $teachers['guru1@akademitari.test']->id,
                'description' => 'Pendalaman teknik barre, center work, dan musikalitas ballet bagi siswa remaja.',
                'capacity' => 10,
                'status' => ClassStatus::Open,
            ],
            [
                'slug' => 'kontemporer-adult',
                'name' => 'Kontemporer Adult',
                'category_id' => $adult->id,
                'teacher_id' => $teachers['guru3@akademitari.test']->id,
                'description' => 'Eksplorasi gerak kontemporer, floorwork, dan ekspresi artistik untuk peserta dewasa.',
                'capacity' => 14,
                'status' => ClassStatus::Open,
            ],
            [
                'slug' => 'urban-choreography-adult',
                'name' => 'Urban Choreography Adult',
                'category_id' => $adult->id,
                'teacher_id' => $teachers['guru2@akademitari.test']->id,
                'description' => 'Kelas koreografi urban dinamis untuk meningkatkan stamina, presisi ritme, dan gaya panggung.',
                'capacity' => 16,
                'status' => ClassStatus::Open,
            ],
        ];

        $classes = [];
        foreach ($classesData as $item) {
            $classes[$item['slug']] = DanceClass::query()->updateOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }

        // Non-conflicting schedules across Studio A, Studio B, and Hall Utama
        $schedulesData = [
            ['class' => 'ballet-kids-pemula', 'day' => DayOfWeek::Monday, 'start' => '15:00:00', 'end' => '16:30:00', 'room' => 'Studio A'],
            ['class' => 'ballet-kids-pemula', 'day' => DayOfWeek::Wednesday, 'start' => '15:00:00', 'end' => '16:30:00', 'room' => 'Studio A'],
            ['class' => 'tari-tradisional-kids', 'day' => DayOfWeek::Tuesday, 'start' => '15:00:00', 'end' => '16:30:00', 'room' => 'Studio B'],
            ['class' => 'hip-hop-teen', 'day' => DayOfWeek::Tuesday, 'start' => '17:00:00', 'end' => '18:30:00', 'room' => 'Studio A'],
            ['class' => 'hip-hop-teen', 'day' => DayOfWeek::Thursday, 'start' => '17:00:00', 'end' => '18:30:00', 'room' => 'Studio A'],
            ['class' => 'ballet-teen-menengah', 'day' => DayOfWeek::Thursday, 'start' => '16:30:00', 'end' => '18:00:00', 'room' => 'Studio B'],
            ['class' => 'kontemporer-adult', 'day' => DayOfWeek::Friday, 'start' => '18:30:00', 'end' => '20:00:00', 'room' => 'Hall Utama'],
            ['class' => 'urban-choreography-adult', 'day' => DayOfWeek::Saturday, 'start' => '10:00:00', 'end' => '11:30:00', 'room' => 'Hall Utama'],
        ];

        foreach ($schedulesData as $item) {
            Schedule::query()->updateOrCreate(
                [
                    'dance_class_id' => $classes[$item['class']]->id,
                    'day_of_week' => $item['day']->value,
                    'start_time' => $item['start'],
                    'period' => $period,
                ],
                [
                    'end_time' => $item['end'],
                    'room' => $item['room'],
                ]
            );
        }

        // Approved enrollments
        $approvedPairs = [
            ['siswa1@akademitari.test', 'ballet-kids-pemula', 'Ingin belajar dasar ballet.'],
            ['siswa2@akademitari.test', 'ballet-kids-pemula', 'Mengikuti rekomendasi orang tua.'],
            ['siswa7@akademitari.test', 'tari-tradisional-kids', 'Suka menari daerah.'],
            ['siswa3@akademitari.test', 'hip-hop-teen', 'Persiapan tampil pensi sekolah.'],
            ['siswa4@akademitari.test', 'hip-hop-teen', 'Ingin melatih koreografi.'],
            ['siswa8@akademitari.test', 'ballet-teen-menengah', 'Melanjutkan kelas sebelumnya.'],
            ['siswa5@akademitari.test', 'kontemporer-adult', 'Fokus teknik kontemporer.'],
            ['siswa6@akademitari.test', 'urban-choreography-adult', 'Jadwal akhir pekan cocok.'],
        ];

        $approvedEnrollments = [];
        foreach ($approvedPairs as [$studentEmail, $classSlug, $note]) {
            $studentId = $students[$studentEmail]->id;
            $classId = $classes[$classSlug]->id;
            $lockKey = Enrollment::lockKeyFor($studentId, $classId);

            $approvedEnrollments["{$studentEmail}|{$classSlug}"] = Enrollment::query()->updateOrCreate(
                ['active_lock_key' => $lockKey],
                [
                    'student_id' => $studentId,
                    'dance_class_id' => $classId,
                    'status' => EnrollmentStatus::Approved,
                    'student_note' => $note,
                    'rejection_reason' => null,
                    'verified_by' => $admin?->id,
                    'verified_at' => now()->subDays(5),
                ]
            );
        }

        // Pending enrollments
        $pendingPairs = [
            ['siswa1@akademitari.test', 'tari-tradisional-kids', 'Ingin mencoba kelas tambahan.'],
            ['siswa5@akademitari.test', 'urban-choreography-adult', 'Tertarik kelas hari Sabtu.'],
        ];

        foreach ($pendingPairs as [$studentEmail, $classSlug, $note]) {
            $studentId = $students[$studentEmail]->id;
            $classId = $classes[$classSlug]->id;
            $lockKey = Enrollment::lockKeyFor($studentId, $classId);

            Enrollment::query()->updateOrCreate(
                ['active_lock_key' => $lockKey],
                [
                    'student_id' => $studentId,
                    'dance_class_id' => $classId,
                    'status' => EnrollmentStatus::Pending,
                    'student_note' => $note,
                    'rejection_reason' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ]
            );
        }

        // Rejected enrollment (active_lock_key = null)
        $rejectedStudentId = $students['siswa2@akademitari.test']->id;
        $rejectedClassId = $classes['kontemporer-adult']->id;
        $hasRejected = Enrollment::query()
            ->where('student_id', $rejectedStudentId)
            ->where('dance_class_id', $rejectedClassId)
            ->where('status', EnrollmentStatus::Rejected->value)
            ->exists();

        if (! $hasRejected) {
            Enrollment::query()->create([
                'student_id' => $rejectedStudentId,
                'dance_class_id' => $rejectedClassId,
                'status' => EnrollmentStatus::Rejected,
                'active_lock_key' => null,
                'student_note' => 'Ingin mencoba kelas kontemporer.',
                'rejection_reason' => 'Usia peserta belum sesuai dengan kategori Adult (18+ tahun). Silakan pilih kategori Kids.',
                'verified_by' => $admin?->id,
                'verified_at' => now()->subDays(3),
            ]);
        }

        // Sample assessments
        $assessmentsData = [
            [
                'key' => 'siswa1@akademitari.test|ballet-kids-pemula',
                'date' => now()->subDays(2)->toDateString(),
                'score' => 88.50,
                'evaluation' => 'Postur tubuh dan ketepatan tempo sudah sangat baik.',
                'progress' => 'Lanjutkan latihan keseimbangan satu kaki di rumah.',
                'creator' => $teachers['guru1@akademitari.test']->id,
            ],
            [
                'key' => 'siswa3@akademitari.test|hip-hop-teen',
                'date' => now()->subDays(1)->toDateString(),
                'score' => 82.00,
                'evaluation' => 'Energi dan isolasi tubuh bagus, power gerakan stabil.',
                'progress' => 'Tingkatkan ketajaman transisi pada hitungan cepat.',
                'creator' => $teachers['guru2@akademitari.test']->id,
            ],
            [
                'key' => 'siswa5@akademitari.test|kontemporer-adult',
                'date' => now()->toDateString(),
                'score' => 91.00,
                'evaluation' => 'Ekspresi artistik dan kontrol floorwork sangat matang.',
                'progress' => 'Siap diproyeksikan untuk pentas akhir semester.',
                'creator' => $teachers['guru3@akademitari.test']->id,
            ],
        ];

        foreach ($assessmentsData as $item) {
            $enrollment = $approvedEnrollments[$item['key']];

            $existing = Assessment::query()
                ->where('enrollment_id', $enrollment->id)
                ->where('period', $period)
                ->whereDate('assessment_date', $item['date'])
                ->first();

            $payload = [
                'enrollment_id' => $enrollment->id,
                'period' => $period,
                'assessment_date' => $item['date'],
                'score' => $item['score'],
                'grade' => Grade::fromScore($item['score']),
                'evaluation_notes' => $item['evaluation'],
                'progress_notes' => $item['progress'],
                'created_by' => $item['creator'],
                'updated_by' => null,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                Assessment::query()->create($payload);
            }
        }
    }
}
