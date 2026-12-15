<?php

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use App\Enums\DecisionType;
use App\Exceptions\DuplicatePendingRequestException;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CorrectionDecisionService;
use App\Services\CorrectionRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTeacherEntryFixture(): array
{
    $school = School::factory()->create();
    $principal = User::factory()->principal()->create(['school_id' => $school->id]);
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

    return compact('school', 'principal', 'teacher', 'class', 'student', 'entry');
}

it('validates proposed status differs from current status and reason length is 10 to 500 characters', function () {
    $fx = createTeacherEntryFixture();

    // Same status as current (absent -> absent)
    $this->actingAs($fx['teacher'])
        ->from(route('teacher.corrections.create', $fx['entry']))
        ->post(route('teacher.corrections.store', $fx['entry']), [
            'proposed_status' => AttendanceStatus::Absent->value,
            'reason' => 'Valid length explanation here.',
        ])
        ->assertSessionHasErrors('proposed_status');

    // Too short reason (< 10 chars)
    $this->actingAs($fx['teacher'])
        ->from(route('teacher.corrections.create', $fx['entry']))
        ->post(route('teacher.corrections.store', $fx['entry']), [
            'proposed_status' => AttendanceStatus::Present->value,
            'reason' => 'Too short',
        ])
        ->assertSessionHasErrors('reason');

    // Too long reason (> 500 chars)
    $this->actingAs($fx['teacher'])
        ->from(route('teacher.corrections.create', $fx['entry']))
        ->post(route('teacher.corrections.store', $fx['entry']), [
            'proposed_status' => AttendanceStatus::Present->value,
            'reason' => str_repeat('a', 501),
        ])
        ->assertSessionHasErrors('reason');

    expect(CorrectionRequest::query()->count())->toBe(0);
});

it('blocks a duplicate pending request with a friendly error instead of a 500', function () {
    $fx = createTeacherEntryFixture();

    $this->actingAs($fx['teacher'])
        ->post(route('teacher.corrections.store', $fx['entry']), [
            'proposed_status' => AttendanceStatus::Excused->value,
            'reason' => 'Parent submitted a medical certificate at the office.',
        ])
        ->assertRedirect(route('teacher.attendance.index', [
            'class_id' => $fx['class']->id,
            'date' => $fx['entry']->date->toDateString(),
        ]))
        ->assertSessionHas('success');

    // Second pending request via HTTP shows friendly error, not 500
    $this->actingAs($fx['teacher'])
        ->from(route('teacher.attendance.index'))
        ->post(route('teacher.corrections.store', $fx['entry']), [
            'proposed_status' => AttendanceStatus::Late->value,
            'reason' => 'Trying to submit a duplicate pending correction request.',
        ])
        ->assertRedirect(route('teacher.attendance.index'))
        ->assertSessionHas('error')
        ->assertSessionHasErrors('proposed_status');

    expect(CorrectionRequest::query()->count())->toBe(1);

    // Also verify service-level DuplicatePendingRequestException
    expect(fn () => app(CorrectionRequestService::class)->create(
        $fx['teacher'],
        $fx['entry'],
        AttendanceStatus::Present,
        'Second pending attempt directly through service.',
    ))->toThrow(DuplicatePendingRequestException::class);
});

it('allows a new correction request for the same entry after the previous one is decided', function () {
    $fx = createTeacherEntryFixture();
    $requestService = app(CorrectionRequestService::class);
    $decisionService = app(CorrectionDecisionService::class);

    $first = $requestService->create(
        $fx['teacher'],
        $fx['entry'],
        AttendanceStatus::Excused,
        'Initial request for excused absence.',
    );
    $decisionService->decide($first, $fx['principal'], DecisionType::Rejected, 'Need signed slip.');

    expect($first->fresh()->pending_entry_id)->toBeNull();

    $second = $requestService->create(
        $fx['teacher'],
        $fx['entry']->fresh(),
        AttendanceStatus::Excused,
        'Signed slip received from parent this morning.',
    );

    expect($second->state)->toBe(CorrectionRequestState::Pending)
        ->and($second->pending_entry_id)->toBe($fx['entry']->id);
});

it('renders teacher attendance, my requests, and principal confirmation pages cleanly', function () {
    $fx = createTeacherEntryFixture();

    $this->actingAs($fx['teacher'])
        ->get(route('teacher.attendance.index', [
            'class_id' => $fx['class']->id,
            'date' => $fx['entry']->date->toDateString(),
        ]))
        ->assertOk()
        ->assertSee($fx['student']->name)
        ->assertSee('Request correction');

    $request = app(CorrectionRequestService::class)->create(
        $fx['teacher'],
        $fx['entry'],
        AttendanceStatus::Excused,
        'Medical appointment documentation submitted by guardian.',
    );

    $this->actingAs($fx['teacher'])
        ->get(route('teacher.requests.index'))
        ->assertOk()
        ->assertSee($fx['student']->name)
        ->assertSee('Pending');

    $this->actingAs($fx['principal'])
        ->get(route('principal.requests.confirm', [$request, 'approve']))
        ->assertOk()
        ->assertSee($fx['student']->name)
        ->assertSee('Confirm Approval');
});

it('authenticates teachers and principals via session login and redirects to role dashboards', function () {
    $fx = createTeacherEntryFixture();

    $this->post(route('login.store'), [
        'email' => $fx['teacher']->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->post(route('login.store'), [
        'email' => $fx['teacher']->email,
        'password' => 'password',
    ])->assertRedirect(route('teacher.attendance.index'));

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'email' => $fx['principal']->email,
        'password' => 'password',
    ])->assertRedirect(route('principal.requests.index'));
});
