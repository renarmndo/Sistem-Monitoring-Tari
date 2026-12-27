<?php

namespace App\Models;

use App\Enums\DayOfWeek;
use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['dance_class_id', 'day_of_week', 'start_time', 'end_time', 'period', 'room'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => DayOfWeek::class,
        ];
    }

    public function danceClass(): BelongsTo
    {
        return $this->belongsTo(DanceClass::class);
    }

    protected function timeRange(): Attribute
    {
        return Attribute::get(function (): string {
            $start = substr((string) $this->start_time, 0, 5);
            $end = substr((string) $this->end_time, 0, 5);

            return "{$start} - {$end}";
        });
    }
}
