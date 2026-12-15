<?php

namespace App\Http\Controllers\Principal;

use App\Enums\DecisionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\DecideCorrectionRequestRequest;
use App\Models\CorrectionRequest;
use App\Models\User;
use App\Services\CorrectionDecisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CorrectionDecisionController extends Controller
{
    public function __construct(
        private readonly CorrectionDecisionService $decisionService,
    ) {}

    public function confirm(Request $request, int $correctionRequest, string $decision): View
    {
        /** @var User $principal */
        $principal = $request->user();
        $principal->loadMissing('school');

        $record = CorrectionRequest::query()
            ->where('school_id', $principal->school_id)
            ->with([
                'attendanceEntry.student',
                'attendanceEntry.schoolClass',
                'requestedBy',
                'decision.decidedBy',
            ])
            ->findOrFail($correctionRequest);

        Gate::authorize('decide', $record);

        $decisionType = $decision === 'approve'
            ? DecisionType::Approved
            : DecisionType::Rejected;

        return view('principal.requests.confirm', [
            'principal' => $principal,
            'correctionRequest' => $record,
            'decisionType' => $decisionType,
        ]);
    }

    public function approve(DecideCorrectionRequestRequest $request, int $correctionRequest): RedirectResponse
    {
        return $this->handleDecision($request, $correctionRequest, DecisionType::Approved);
    }

    public function reject(DecideCorrectionRequestRequest $request, int $correctionRequest): RedirectResponse
    {
        return $this->handleDecision($request, $correctionRequest, DecisionType::Rejected);
    }

    private function handleDecision(
        DecideCorrectionRequestRequest $request,
        int $correctionRequestId,
        DecisionType $decision,
    ): RedirectResponse {
        /** @var User $principal */
        $principal = $request->user();

        $record = CorrectionRequest::query()
            ->where('school_id', $principal->school_id)
            ->findOrFail($correctionRequestId);

        Gate::authorize('decide', $record);

        $result = $this->decisionService->decide(
            $record,
            $principal,
            $decision,
            $request->validated('note'),
        );

        $flashType = $result->isDecided() ? 'success' : 'error';

        return redirect()
            ->route('principal.requests.index')
            ->with($flashType, $result->message);
    }
}
