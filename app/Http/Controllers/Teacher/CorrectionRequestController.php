<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AttendanceStatus;
use App\Exceptions\DuplicatePendingRequestException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCorrectionRequestRequest;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\User;
use App\Services\CorrectionRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CorrectionRequestController extends Controller
{
    public function __construct(
        private readonly CorrectionRequestService $correctionRequestService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAnyForTeacher', CorrectionRequest::class);

        /** @var User $teacher */
        $teacher = $request->user();
        $teacher->loadMissing('school');

        $requests = CorrectionRequest::query()
            ->where('school_id', $teacher->school_id)
            ->where('requested_by', $teacher->id)
            ->with([
                'attendanceEntry.student',
                'attendanceEntry.schoolClass',
                'decision.decidedBy',
            ])
            ->latest('requested_at')
            ->paginate(12);

        return view('teacher.requests.index', [
            'teacher' => $teacher,
            'requests' => $requests,
        ]);
    }

    public function create(Request $request, int $attendanceEntry): View|RedirectResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();
        $teacher->loadMissing('school');

        $entry = AttendanceEntry::query()
            ->where('school_id', $teacher->school_id)
            ->with(['student', 'schoolClass', 'submittedBy', 'pendingCorrectionRequest'])
            ->findOrFail($attendanceEntry);

        Gate::authorize('create', [CorrectionRequest::class, $entry]);

        if ($entry->pendingCorrectionRequest !== null) {
            return redirect()
                ->route('teacher.attendance.index', [
                    'class_id' => $entry->school_class_id,
                    'date' => $entry->date->toDateString(),
                ])
                ->with('error', "A pending correction request already exists for {$entry->student->name} on {$entry->date->format('M j, Y')}.");
        }

        $statusOptions = array_values(array_filter(
            AttendanceStatus::cases(),
            fn (AttendanceStatus $status): bool => $status !== $entry->status,
        ));

        return view('teacher.corrections.create', [
            'teacher' => $teacher,
            'entry' => $entry,
            'statusOptions' => $statusOptions,
        ]);
    }

    public function store(StoreCorrectionRequestRequest $request, int $attendanceEntry): RedirectResponse
    {
        /** @var User $teacher */
        $teacher = $request->user();

        $entry = AttendanceEntry::query()
            ->where('school_id', $teacher->school_id)
            ->with('student')
            ->findOrFail($attendanceEntry);

        Gate::authorize('create', [CorrectionRequest::class, $entry]);

        $proposedStatus = AttendanceStatus::from($request->validated('proposed_status'));
        $reason = (string) $request->validated('reason');

        try {
            $this->correctionRequestService->create($teacher, $entry, $proposedStatus, $reason);
        } catch (DuplicatePendingRequestException $exception) {
            return back()
                ->withInput()
                ->withErrors(['proposed_status' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        } catch (ValidationException $exception) {
            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', collect($exception->errors())->flatten()->first() ?? 'Could not submit correction request.');
        }

        return redirect()
            ->route('teacher.attendance.index', [
                'class_id' => $entry->school_class_id,
                'date' => $entry->date->toDateString(),
            ])
            ->with('success', "Correction request submitted for {$entry->student->name} ({$entry->date->format('M j, Y')}).");
    }
}
