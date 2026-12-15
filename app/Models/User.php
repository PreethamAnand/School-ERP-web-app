<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['school_id', 'name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function assignedClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'class_teacher', 'user_id', 'school_class_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<AttendanceEntry, $this>
     */
    public function submittedAttendanceEntries(): HasMany
    {
        return $this->hasMany(AttendanceEntry::class, 'submitted_by');
    }

    /**
     * @return HasMany<CorrectionRequest, $this>
     */
    public function correctionRequests(): HasMany
    {
        return $this->hasMany(CorrectionRequest::class, 'requested_by');
    }

    /**
     * @return HasMany<CorrectionDecision, $this>
     */
    public function correctionDecisions(): HasMany
    {
        return $this->hasMany(CorrectionDecision::class, 'decided_by');
    }

    public function isTeacher(): bool
    {
        return $this->role === UserRole::Teacher;
    }

    public function isPrincipal(): bool
    {
        return $this->role === UserRole::Principal;
    }

    public function teachesClass(SchoolClass|int $schoolClass): bool
    {
        $classId = $schoolClass instanceof SchoolClass ? $schoolClass->getKey() : $schoolClass;

        return $this->assignedClasses()
            ->where('school_classes.id', $classId)
            ->where('school_classes.school_id', $this->school_id)
            ->exists();
    }
}
