<?php

namespace App\Models;

use App\Enums\Grade;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'enrollment_id',
    'period',
    'assessment_date',
    'score',
    'grade',
    'evaluation_notes',
    'progress_notes',
    'created_by',
    'updated_by',
])]
class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'score' => 'decimal:2',
            'grade' => Grade::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Assessment $assessment): void {
            $assessment->grade = $assessment->score !== null
                ? Grade::fromScore((float) $assessment->score)
                : null;
        });
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
