<?php

namespace App\Http\Controllers\Principal;

use App\Enums\CorrectionRequestState;
use App\Http\Controllers\Controller;
use App\Models\CorrectionDecision;
use App\Models\CorrectionRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CorrectionQueueController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAnyForPrincipal', CorrectionRequest::class);

        /** @var User $principal */
        $principal = $request->user();
        $principal->loadMissing('school');

        $pendingRequests = CorrectionRequest::query()
            ->where('school_id', $principal->school_id)
            ->where('state', CorrectionRequestState::Pending)
            ->with([
                'attendanceEntry.student',
                'attendanceEntry.schoolClass',
                'requestedBy',
            ])
            ->orderBy('requested_at')
            ->paginate(12);

        $pendingCount = $pendingRequests->total();
        $historyCount = CorrectionDecision::query()
            ->whereHas('correctionRequest', fn ($query) => $query->where('school_id', $principal->school_id))
            ->count();

        return view('principal.requests.index', [
            'principal' => $principal,
            'pendingRequests' => $pendingRequests,
            'pendingCount' => $pendingCount,
            'historyCount' => $historyCount,
        ]);
    }

    public function history(Request $request): View
    {
        Gate::authorize('viewAnyForPrincipal', CorrectionRequest::class);

        /** @var User $principal */
        $principal = $request->user();
        $principal->loadMissing('school');

        $decisions = CorrectionDecision::query()
            ->whereHas('correctionRequest', fn ($query) => $query->where('school_id', $principal->school_id))
            ->with([
                'decidedBy',
                'correctionRequest.requestedBy',
                'correctionRequest.attendanceEntry.student',
                'correctionRequest.attendanceEntry.schoolClass',
            ])
            ->latest('decided_at')
            ->paginate(15);

        $pendingCount = CorrectionRequest::query()
            ->where('school_id', $principal->school_id)
            ->where('state', CorrectionRequestState::Pending)
            ->count();
        $historyCount = $decisions->total();

        return view('principal.requests.history', [
            'principal' => $principal,
            'decisions' => $decisions,
            'pendingCount' => $pendingCount,
            'historyCount' => $historyCount,
        ]);
    }
}
