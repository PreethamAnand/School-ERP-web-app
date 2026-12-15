<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AttendanceEntry;
use App\Models\SchoolClass;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('access-teacher-portal');

        /** @var User $teacher */
        $teacher = $request->user();
        $teacher->loadMissing('school');

        $assignedClasses = $teacher->assignedClasses()
            ->where('school_classes.school_id', $teacher->school_id)
            ->orderBy('name')
            ->get();

        $selectedClass = null;
        $requestedClassId = $request->query('class_id');

        if ($requestedClassId !== null && $requestedClassId !== '') {
            $selectedClass = SchoolClass::query()
                ->where('school_id', $teacher->school_id)
                ->findOrFail((int) $requestedClassId);

            Gate::authorize('viewAttendance', $selectedClass);
        } else {
            $selectedClass = $assignedClasses->first();
        }

        $availableDates = collect();
        $selectedDate = null;
        $entries = collect();

        if ($selectedClass !== null) {
            $availableDates = AttendanceEntry::query()
                ->where('school_id', $teacher->school_id)
                ->where('school_class_id', $selectedClass->id)
                ->selectRaw('DATE(date) as entry_date')
                ->distinct()
                ->orderByDesc('entry_date')
                ->pluck('entry_date');

            $requestedDate = $request->query('date');
            if (is_string($requestedDate) && $requestedDate !== '') {
                try {
                    $selectedDate = Carbon::createFromFormat('Y-m-d', $requestedDate)->toDateString();
                } catch (Throwable) {
                    $selectedDate = $availableDates->first() ?? now()->toDateString();
                }
            } else {
                $selectedDate = $availableDates->first() ?? now()->toDateString();
            }

            $entries = AttendanceEntry::query()
                ->where('attendance_entries.school_id', $teacher->school_id)
                ->where('attendance_entries.school_class_id', $selectedClass->id)
                ->whereDate('attendance_entries.date', $selectedDate)
                ->with(['student', 'submittedBy', 'pendingCorrectionRequest'])
                ->join('students', 'students.id', '=', 'attendance_entries.student_id')
                ->orderBy('students.roll_no')
                ->select('attendance_entries.*')
                ->get();
        }

        return view('teacher.attendance.index', [
            'teacher' => $teacher,
            'assignedClasses' => $assignedClasses,
            'selectedClass' => $selectedClass,
            'availableDates' => $availableDates,
            'selectedDate' => $selectedDate,
            'entries' => $entries,
        ]);
    }
}
