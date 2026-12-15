<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use App\Exceptions\DuplicatePendingRequestException;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorrectionRequestService
{
    public function create(
        User $teacher,
        AttendanceEntry $entry,
        AttendanceStatus $proposedStatus,
        string $reason,
    ): CorrectionRequest {
        try {
            return DB::transaction(function () use ($teacher, $entry, $proposedStatus, $reason): CorrectionRequest {
                $lockedEntry = AttendanceEntry::query()
                    ->whereKey($entry->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($proposedStatus === $lockedEntry->status) {
                    throw ValidationException::withMessages([
                        'proposed_status' => "Proposed status must differ from the current status ({$lockedEntry->status->label()}).",
                    ]);
                }

                $alreadyPending = CorrectionRequest::query()
                    ->where('pending_entry_id', $lockedEntry->id)
                    ->exists();

                if ($alreadyPending) {
                    throw new DuplicatePendingRequestException;
                }

                return CorrectionRequest::query()->create([
                    'school_id' => $lockedEntry->school_id,
                    'attendance_entry_id' => $lockedEntry->id,
                    'requested_by' => $teacher->id,
                    'original_status' => $lockedEntry->status,
                    'proposed_status' => $proposedStatus,
                    'reason' => trim($reason),
                    'state' => CorrectionRequestState::Pending,
                    'pending_entry_id' => $lockedEntry->id,
                    'requested_at' => now(),
                ]);
            }, 3);
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw new DuplicatePendingRequestException;
            }

            throw $exception;
        }
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        return $sqlState === '23000' && (int) $driverCode === 1062;
    }
}
