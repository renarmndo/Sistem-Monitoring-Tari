<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'student_id',
    'dance_class_id',
    'status',
    'active_lock_key',
    'student_note',
    'rejection_reason',
    'verified_by',
    'verified_at',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public static function lockKeyFor(int $studentId, int $danceClassId): string
    {
        return "{$studentId}:{$danceClassId}";
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function danceClass(): BelongsTo
    {
        return $this->belongsTo(DanceClass::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class)
            ->orderByDesc('assessment_date')
            ->orderByDesc('id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', EnrollmentStatus::Pending->value);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', EnrollmentStatus::Approved->value);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', EnrollmentStatus::Rejected->value);
    }
}
