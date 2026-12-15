<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\DecisionType;
use Database\Factories\CorrectionDecisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'correction_request_id',
    'decided_by',
    'decision',
    'note',
    'previous_status',
    'resulting_status',
    'decided_at',
])]
class CorrectionDecision extends Model
{
    /** @use HasFactory<CorrectionDecisionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => DecisionType::class,
            'previous_status' => AttendanceStatus::class,
            'resulting_status' => AttendanceStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Correction decisions are append-only and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new LogicException('Correction decisions are append-only and cannot be deleted.');
        });
    }

    /**
     * @return BelongsTo<CorrectionRequest, $this>
     */
    public function correctionRequest(): BelongsTo
    {
        return $this->belongsTo(CorrectionRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
