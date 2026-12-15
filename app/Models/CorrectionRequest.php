<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use Database\Factories\CorrectionRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'school_id',
    'attendance_entry_id',
    'requested_by',
    'original_status',
    'proposed_status',
    'reason',
    'state',
    'pending_entry_id',
    'requested_at',
])]
class CorrectionRequest extends Model
{
    /** @use HasFactory<CorrectionRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_status' => AttendanceStatus::class,
            'proposed_status' => AttendanceStatus::class,
            'state' => CorrectionRequestState::class,
            'requested_at' => 'datetime',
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
     * @return BelongsTo<AttendanceEntry, $this>
     */
    public function attendanceEntry(): BelongsTo
    {
        return $this->belongsTo(AttendanceEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return HasOne<CorrectionDecision, $this>
     */
    public function decision(): HasOne
    {
        return $this->hasOne(CorrectionDecision::class);
    }

    public function isPending(): bool
    {
        return $this->state === CorrectionRequestState::Pending;
    }

    public function isStale(): bool
    {
        $entry = $this->attendanceEntry;

        if ($entry === null) {
            return false;
        }

        return $entry->status !== $this->original_status;
    }
}
