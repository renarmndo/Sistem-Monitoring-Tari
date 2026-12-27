<?php

namespace App\Models;

use App\Services\SettingService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value', 'group', 'type', 'updated_by'])]
class SystemSetting extends Model
{
    protected static function booted(): void
    {
        $flush = static fn (): bool => Cache::forget(SettingService::CACHE_KEY);

        static::saved($flush);
        static::deleted($flush);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
