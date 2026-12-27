<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SettingService
{
    public const CACHE_KEY = 'system_settings';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'academy_name' => config('app.name', 'Akademi Tari'),
            'academy_tagline' => 'Pembelajaran & Monitoring Kemampuan Tari Terstruktur',
            'academy_description' => 'Akademi tari terpadu untuk anak, remaja, dan dewasa dengan kurikulum terstruktur, pengajar berpengalaman, dan pemantauan perkembangan rutin.',
            'academy_address' => 'Jl. Seni Budaya No. 18, Jakarta Selatan',
            'academy_email' => 'info@akademitari.test',
            'academy_phone' => '0812-0000-0000',
            'academy_hours' => 'Senin – Sabtu, 08:00 – 20:00',
            'academy_logo' => null,
            'active_period' => 'Semester Ganjil 2026/2027',
            'allow_teacher_grading' => '1',
            'allow_student_registration' => '1',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $defaults = self::defaults();

        if (! Schema::hasTable('system_settings')) {
            return $defaults;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return SystemSetting::query()
                ->pluck('value', 'key')
                ->toArray();
        });

        $merged = $defaults;
        foreach ($stored as $key => $value) {
            if ($value !== null && $value !== '') {
                $merged[$key] = $value;
            } elseif (array_key_exists($key, $defaults) && $key === 'academy_logo') {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values, ?User $updatedBy = null): void
    {
        foreach ($values as $key => $value) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => is_bool($value) ? ($value ? '1' : '0') : $value,
                    'updated_by' => $updatedBy?->id,
                ]
            );
        }

        $this->clearCache();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
