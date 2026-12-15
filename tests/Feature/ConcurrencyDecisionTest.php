<?php

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use App\Models\AttendanceEntry;
use App\Models\CorrectionDecision;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

uses(DatabaseTruncation::class);

it('handles simultaneous approve and reject from two separate PHP processes with exactly one decision row and matching attendance', function () {
    // DatabaseTruncation runs without wrapping the test in a transaction, so child PHP processes see committed rows.
    $school = School::factory()->create(['name' => 'Concurrency Test School']);
    $principal = User::factory()->principal()->create(['school_id' => $school->id, 'name' => 'Principal Concurrent']);
    $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $teacher->assignedClasses()->attach($class->id);
    $student = Student::factory()->create(['school_id' => $school->id, 'school_class_id' => $class->id]);
    $entry = AttendanceEntry::factory()->create([
        'school_id' => $school->id,
        'school_class_id' => $class->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Absent,
        'submitted_by' => $teacher->id,
    ]);
    $correctionRequest = CorrectionRequest::factory()->create([
        'school_id' => $school->id,
        'attendance_entry_id' => $entry->id,
        'requested_by' => $teacher->id,
        'original_status' => AttendanceStatus::Absent,
        'proposed_status' => AttendanceStatus::Excused,
        'state' => CorrectionRequestState::Pending,
        'pending_entry_id' => $entry->id,
    ]);

    $token = uniqid('conc_', true);
    $readyApprove = storage_path("framework/testing/{$token}_ready_approve");
    $readyReject = storage_path("framework/testing/{$token}_ready_reject");
    $barrierFile = storage_path("framework/testing/{$token}_barrier");

    @unlink($readyApprove);
    @unlink($readyReject);
    @unlink($barrierFile);

    $childEnv = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => (string) config('database.default'),
        'DB_HOST' => (string) config('database.connections.mysql.host'),
        'DB_PORT' => (string) config('database.connections.mysql.port'),
        'DB_DATABASE' => (string) config('database.connections.mysql.database'),
        'DB_USERNAME' => (string) config('database.connections.mysql.username'),
        'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
    ];

    try {
        $script = base_path('tests/Support/concurrent_decide.php');

        $approveProcess = new Process([
            PHP_BINARY,
            $script,
            (string) $correctionRequest->id,
            (string) $principal->id,
            'approved',
            $readyApprove,
            $barrierFile,
        ], base_path(), $childEnv);

        $rejectProcess = new Process([
            PHP_BINARY,
            $script,
            (string) $correctionRequest->id,
            (string) $principal->id,
            'rejected',
            $readyReject,
            $barrierFile,
        ], base_path(), $childEnv);

        $approveProcess->start();
        $rejectProcess->start();

        $readyDeadline = microtime(true) + 15.0;
        while (! (file_exists($readyApprove) && file_exists($readyReject))) {
            if (microtime(true) > $readyDeadline) {
                throw new RuntimeException('Timed out waiting for concurrent worker processes to boot.');
            }
            usleep(2000);
        }

        // Release both processes at the same moment.
        file_put_contents($barrierFile, 'go');

        $approveProcess->wait();
        $rejectProcess->wait();

        expect($approveProcess->isSuccessful())->toBeTrue($approveProcess->getErrorOutput())
            ->and($rejectProcess->isSuccessful())->toBeTrue($rejectProcess->getErrorOutput());

        $approveOut = json_decode($approveProcess->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        $rejectOut = json_decode($rejectProcess->getOutput(), true, 512, JSON_THROW_ON_ERROR);

        $statuses = [$approveOut['status'], $rejectOut['status']];
        sort($statuses);

        expect($statuses)->toBe(['already_decided', 'decided']);

        $decisions = CorrectionDecision::query()
            ->where('correction_request_id', $correctionRequest->id)
            ->get();

        expect($decisions)->toHaveCount(1);

        $decision = $decisions->first();
        $freshRequest = $correctionRequest->fresh();
        $freshEntry = $entry->fresh();

        expect($freshRequest->pending_entry_id)->toBeNull()
            ->and($freshRequest->state->value)->toBe($decision->decision->value)
            ->and($freshEntry->status)->toBe($decision->resulting_status);

        if ($decision->decision->value === 'approved') {
            expect($freshEntry->status)->toBe(AttendanceStatus::Excused)
                ->and($approveOut['status'])->toBe('decided')
                ->and($rejectOut['status'])->toBe('already_decided')
                ->and($rejectOut['message'])->toContain('Already approved by Principal Concurrent at');
        } else {
            expect($freshEntry->status)->toBe(AttendanceStatus::Absent)
                ->and($rejectOut['status'])->toBe('decided')
                ->and($approveOut['status'])->toBe('already_decided')
                ->and($approveOut['message'])->toContain('Already rejected by Principal Concurrent at');
        }
    } finally {
        @unlink($readyApprove);
        @unlink($readyReject);
        @unlink($barrierFile);

        DB::table('correction_decisions')->where('correction_request_id', $correctionRequest->id)->delete();
        DB::table('correction_requests')->where('school_id', $school->id)->delete();
        DB::table('attendance_entries')->where('school_id', $school->id)->delete();
        DB::table('students')->where('school_id', $school->id)->delete();
        DB::table('class_teacher')->where('school_class_id', $class->id)->delete();
        DB::table('school_classes')->where('school_id', $school->id)->delete();
        DB::table('users')->where('school_id', $school->id)->delete();
        DB::table('schools')->where('id', $school->id)->delete();
    }
});
