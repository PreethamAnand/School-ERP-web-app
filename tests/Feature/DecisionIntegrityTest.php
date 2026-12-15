<?php

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use App\Enums\DecisionType;
use App\Models\AttendanceEntry;
use App\Models\CorrectionDecision;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CorrectionDecisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createDecisionFixture(
    AttendanceStatus $entryStatus = AttendanceStatus::Absent,
    AttendanceStatus $originalStatus = AttendanceStatus::Absent,
    AttendanceStatus $proposedStatus = AttendanceStatus::Excused,
): array {
    $school = School::factory()->create();
    $principal = User::factory()->principal()->create([
        'school_id' => $school->id,
        'name' => 'Evelyn Harper',
    ]);
    $teacher = User::factory()->teacher()->create(['school_id' => $school->id]);
    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $teacher->assignedClasses()->attach($class->id);
    $student = Student::factory()->create(['school_id' => $school->id, 'school_class_id' => $class->id]);
    $entry = AttendanceEntry::factory()->create([
        'school_id' => $school->id,
        'school_class_id' => $class->id,
        'student_id' => $student->id,
        'status' => $entryStatus,
        'submitted_by' => $teacher->id,
    ]);
    $correctionRequest = CorrectionRequest::factory()->create([
        'school_id' => $school->id,
        'attendance_entry_id' => $entry->id,
        'requested_by' => $teacher->id,
        'original_status' => $originalStatus,
        'proposed_status' => $proposedStatus,
        'state' => CorrectionRequestState::Pending,
        'pending_entry_id' => $entry->id,
    ]);

    return compact('school', 'principal', 'teacher', 'class', 'student', 'entry', 'correctionRequest');
}

it('updates attendance and writes an append-only audit record on approval', function () {
    $fx = createDecisionFixture(AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Excused);

    $this->actingAs($fx['principal'])
        ->post(route('principal.requests.approve', $fx['correctionRequest']), [
            'note' => 'Verified medical slip.',
        ])
        ->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('success');

    $entry = $fx['entry']->fresh();
    $req = $fx['correctionRequest']->fresh();
    $decision = CorrectionDecision::query()->where('correction_request_id', $req->id)->first();

    expect($entry->status)->toBe(AttendanceStatus::Excused)
        ->and($req->state)->toBe(CorrectionRequestState::Approved)
        ->and($req->pending_entry_id)->toBeNull()
        ->and($decision)->not->toBeNull()
        ->and($decision->decided_by)->toBe($fx['principal']->id)
        ->and($decision->decision)->toBe(DecisionType::Approved)
        ->and($decision->previous_status)->toBe(AttendanceStatus::Absent)
        ->and($decision->resulting_status)->toBe(AttendanceStatus::Excused)
        ->and($decision->note)->toBe('Verified medical slip.');

    // History tab renders the audit record
    $this->actingAs($fx['principal'])
        ->get(route('principal.requests.history'))
        ->assertOk()
        ->assertSee($fx['student']->name)
        ->assertSee('Verified medical slip.');
});

it('leaves attendance unchanged and records audit decision on rejection', function () {
    $fx = createDecisionFixture(AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Present);

    $this->actingAs($fx['principal'])
        ->post(route('principal.requests.reject', $fx['correctionRequest']), [
            'note' => 'Student was not in homeroom.',
        ])
        ->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('success');

    $entry = $fx['entry']->fresh();
    $req = $fx['correctionRequest']->fresh();
    $decision = CorrectionDecision::query()->where('correction_request_id', $req->id)->first();

    expect($entry->status)->toBe(AttendanceStatus::Absent)
        ->and($req->state)->toBe(CorrectionRequestState::Rejected)
        ->and($req->pending_entry_id)->toBeNull()
        ->and($decision)->not->toBeNull()
        ->and($decision->decision)->toBe(DecisionType::Rejected)
        ->and($decision->previous_status)->toBe(AttendanceStatus::Absent)
        ->and($decision->resulting_status)->toBe(AttendanceStatus::Absent);
});

it('prevents repeating a decision or rejecting after approval and leaves one outcome and one decision row', function () {
    $fx = createDecisionFixture(AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Excused);

    // First: approve
    $this->actingAs($fx['principal'])
        ->post(route('principal.requests.approve', $fx['correctionRequest']))
        ->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('success');

    // Second: repeat approve
    $repeatResponse = $this->actingAs($fx['principal'])
        ->post(route('principal.requests.approve', $fx['correctionRequest']));

    $repeatResponse->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('error');
    expect(session('error'))->toContain('Already approved by Evelyn Harper at');

    // Third: reject after approve
    $rejectResponse = $this->actingAs($fx['principal'])
        ->post(route('principal.requests.reject', $fx['correctionRequest']));

    $rejectResponse->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('error');
    expect(session('error'))->toContain('Already approved by Evelyn Harper at');

    expect(CorrectionDecision::query()->where('correction_request_id', $fx['correctionRequest']->id)->count())->toBe(1)
        ->and($fx['correctionRequest']->fresh()->state)->toBe(CorrectionRequestState::Approved)
        ->and($fx['entry']->fresh()->status)->toBe(AttendanceStatus::Excused);
});

it('blocks approval when attendance has become stale, leaving it pending so the principal can still reject', function () {
    // Request recorded original_status=absent, but attendance is now late
    $fx = createDecisionFixture(AttendanceStatus::Late, AttendanceStatus::Absent, AttendanceStatus::Excused);

    $approveResponse = $this->actingAs($fx['principal'])
        ->post(route('principal.requests.approve', $fx['correctionRequest']));

    $approveResponse->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('error');
    expect(session('error'))->toContain('Cannot approve');

    expect($fx['correctionRequest']->fresh()->state)->toBe(CorrectionRequestState::Pending)
        ->and($fx['correctionRequest']->fresh()->pending_entry_id)->toBe($fx['entry']->id)
        ->and($fx['entry']->fresh()->status)->toBe(AttendanceStatus::Late)
        ->and(CorrectionDecision::query()->count())->toBe(0);

    // Principal can still reject the stale request
    $this->actingAs($fx['principal'])
        ->post(route('principal.requests.reject', $fx['correctionRequest']), [
            'note' => 'Already marked late separately.',
        ])
        ->assertRedirect(route('principal.requests.index'))
        ->assertSessionHas('success');

    expect($fx['correctionRequest']->fresh()->state)->toBe(CorrectionRequestState::Rejected)
        ->and($fx['correctionRequest']->fresh()->pending_entry_id)->toBeNull()
        ->and($fx['entry']->fresh()->status)->toBe(AttendanceStatus::Late)
        ->and(CorrectionDecision::query()->count())->toBe(1);
});

it('rolls back decision, request state, and attendance if a failure happens midway through the transaction', function () {
    $fx = createDecisionFixture(AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Present);

    // Simulate a failure on the final write inside the transaction (updating attendance_entries)
    AttendanceEntry::updating(function (): void {
        throw new RuntimeException('Simulated mid-transaction failure');
    });

    try {
        expect(fn () => app(CorrectionDecisionService::class)->decide(
            $fx['correctionRequest'],
            $fx['principal'],
            DecisionType::Approved,
            'Should roll back completely.',
        ))->toThrow(RuntimeException::class, 'Simulated mid-transaction failure');
    } finally {
        AttendanceEntry::flushEventListeners();
    }

    expect(CorrectionDecision::query()->count())->toBe(0)
        ->and($fx['correctionRequest']->fresh()->state)->toBe(CorrectionRequestState::Pending)
        ->and($fx['correctionRequest']->fresh()->pending_entry_id)->toBe($fx['entry']->id)
        ->and($fx['entry']->fresh()->status)->toBe(AttendanceStatus::Absent);
});

it('enforces append-only immutability on correction decisions', function () {
    $fx = createDecisionFixture(AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Excused);

    $result = app(CorrectionDecisionService::class)->decide(
        $fx['correctionRequest'],
        $fx['principal'],
        DecisionType::Approved,
    );

    $decision = $result->decision;

    expect(fn () => $decision->update(['note' => 'Tampered']))->toThrow(LogicException::class)
        ->and(fn () => $decision->delete())->toThrow(LogicException::class);
});
