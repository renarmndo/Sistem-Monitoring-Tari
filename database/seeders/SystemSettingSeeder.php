<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'academy_name',
                'group' => 'academy',
                'type' => 'string',
                'value' => 'Akademi Tari Nusantara',
            ],
            [
                'key' => 'academy_tagline',
                'group' => 'academy',
                'type' => 'string',
                'value' => 'Pembelajaran & Monitoring Kemampuan Tari Terstruktur',
            ],
            [
                'key' => 'academy_description',
                'group' => 'academy',
                'type' => 'text',
                'value' => 'Akademi tari terpadu untuk anak, remaja, dan dewasa dengan kurikulum terstruktur, pengajar berpengalaman, dan pemantauan perkembangan rutin.',
            ],
            [
                'key' => 'academy_address',
                'group' => 'academy',
                'type' => 'text',
                'value' => 'Jl. Seni Budaya No. 18, Jakarta Selatan',
            ],
            [
                'key' => 'academy_email',
                'group' => 'academy',
                'type' => 'string',
                'value' => 'info@akademitari.test',
            ],
            [
                'key' => 'academy_phone',
                'group' => 'academy',
                'type' => 'string',
                'value' => '0812-0000-0000',
            ],
            [
                'key' => 'academy_hours',
                'group' => 'academy',
                'type' => 'string',
                'value' => 'Senin – Sabtu, 08:00 – 20:00',
            ],
            [
                'key' => 'academy_logo',
                'group' => 'academy',
                'type' => 'image',
                'value' => null,
            ],
            [
                'key' => 'active_period',
                'group' => 'operational',
                'type' => 'string',
                'value' => 'Semester Ganjil 2026/2027',
            ],
            [
                'key' => 'allow_teacher_grading',
                'group' => 'policy',
                'type' => 'boolean',
                'value' => '1',
            ],
            [
                'key' => 'allow_student_registration',
                'group' => 'policy',
                'type' => 'boolean',
                'value' => '1',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
