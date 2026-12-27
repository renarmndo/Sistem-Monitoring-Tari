<?php

namespace App\Models;

use App\Enums\ClassStatus;
use App\Enums\EnrollmentStatus;
use Database\Factories\DanceClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['category_id', 'teacher_id', 'name', 'slug', 'description', 'capacity', 'status'])]
class DanceClass extends Model
{
    /** @use HasFactory<DanceClassFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'status' => ClassStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DanceClass $danceClass): void {
            if (blank($danceClass->slug)) {
                $danceClass->slug = static::generateUniqueSlug($danceClass->name);
            }
        });

        static::updating(function (DanceClass $danceClass): void {
            if ($danceClass->isDirty('name') && ! $danceClass->isDirty('slug')) {
                $danceClass->slug = static::generateUniqueSlug($danceClass->name, $danceClass->id);
            }
        });
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class)
            ->orderBy('day_of_week')
            ->orderBy('start_time');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function approvedEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)
            ->where('status', EnrollmentStatus::Approved->value);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments', 'dance_class_id', 'student_id')
            ->wherePivot('status', EnrollmentStatus::Approved->value)
            ->withPivot(['id', 'status', 'verified_at'])
            ->withTimestamps();
    }

    protected function remainingCapacity(): Attribute
    {
        return Attribute::get(function (): int {
            $approvedCount = array_key_exists('approved_enrollments_count', $this->attributes)
                ? (int) $this->attributes['approved_enrollments_count']
                : $this->approvedEnrollments()->count();

            return max(0, $this->capacity - $approvedCount);
        });
    }

    public function isOpenForEnrollment(): bool
    {
        return $this->status === ClassStatus::Open && $this->remaining_capacity > 0;
    }
}
