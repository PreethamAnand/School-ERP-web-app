<?php

namespace App\Services;

use App\Enums\CorrectionRequestState;
use App\Enums\DecisionType;
use App\Models\AttendanceEntry;
use App\Models\CorrectionDecision;
use App\Models\CorrectionRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CorrectionDecisionService
{
    public function decide(
        CorrectionRequest $correctionRequest,
        User $principal,
        DecisionType $decision,
        ?string $note = null,
    ): CorrectionDecisionResult {
        return DB::transaction(function () use ($correctionRequest, $principal, $decision, $note): CorrectionDecisionResult {
            $lockedRequest = CorrectionRequest::query()
                ->whereKey($correctionRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedEntry = AttendanceEntry::query()
                ->whereKey($lockedRequest->attendance_entry_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->state !== CorrectionRequestState::Pending) {
                $existingDecision = CorrectionDecision::query()
                    ->with('decidedBy')
                    ->where('correction_request_id', $lockedRequest->id)
                    ->first();

                $deciderName = $existingDecision?->decidedBy?->name ?? 'Unknown';
                $decidedAt = $existingDecision?->decided_at?->format('M j, Y g:i A') ?? 'unknown time';

                return new CorrectionDecisionResult(
                    status: 'already_decided',
                    message: "Already {$lockedRequest->state->value} by {$deciderName} at {$decidedAt}",
                    correctionRequest: $lockedRequest,
                    decision: $existingDecision,
                );
            }

            if ($decision === DecisionType::Approved && $lockedEntry->status !== $lockedRequest->original_status) {
                return new CorrectionDecisionResult(
                    status: 'stale',
                    message: "Cannot approve: attendance is currently {$lockedEntry->status->label()}, which differs from the original {$lockedRequest->original_status->label()} status. The request remains pending so you may reject it.",
                    correctionRequest: $lockedRequest,
                    decision: null,
                );
            }

            $previousStatus = $lockedEntry->status;
            $resultingStatus = $decision === DecisionType::Approved
                ? $lockedRequest->proposed_status
                : $lockedEntry->status;

            $trimmedNote = $note !== null ? trim($note) : null;
            if ($trimmedNote === '') {
                $trimmedNote = null;
            }

            $createdDecision = CorrectionDecision::query()->create([
                'correction_request_id' => $lockedRequest->id,
                'decided_by' => $principal->id,
                'decision' => $decision,
                'note' => $trimmedNote,
                'previous_status' => $previousStatus,
                'resulting_status' => $resultingStatus,
                'decided_at' => now(),
            ]);

            $lockedRequest->update([
                'state' => $decision === DecisionType::Approved
                    ? CorrectionRequestState::Approved
                    : CorrectionRequestState::Rejected,
                'pending_entry_id' => null,
            ]);

            if ($decision === DecisionType::Approved) {
                $lockedEntry->update([
                    'status' => $lockedRequest->proposed_status,
                ]);
            }

            return new CorrectionDecisionResult(
                status: 'decided',
                message: $decision === DecisionType::Approved
                    ? "Approved correction request. Attendance updated from {$previousStatus->label()} to {$resultingStatus->label()}."
                    : "Rejected correction request. Attendance remains {$previousStatus->label()}.",
                correctionRequest: $lockedRequest->fresh(),
                decision: $createdDecision,
            );
        }, 3);
    }
}
