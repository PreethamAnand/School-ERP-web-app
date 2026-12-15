<?php

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function createTwoSchoolScenario(): array
{
    $schoolA = School::factory()->create(['name' => 'School A']);
    $schoolB = School::factory()->create(['name' => 'School B']);

    $principalA = User::factory()->principal()->create(['school_id' => $schoolA->id, 'name' => 'Principal A']);
    $teacherA1 = User::factory()->teacher()->create(['school_id' => $schoolA->id, 'name' => 'Teacher A1']);
    $teacherA2 = User::factory()->teacher()->create(['school_id' => $schoolA->id, 'name' => 'Teacher A2']);

    $principalB = User::factory()->principal()->create(['school_id' => $schoolB->id, 'name' => 'Principal B']);
    $teacherB1 = User::factory()->teacher()->create(['school_id' => $schoolB->id, 'name' => 'Teacher B1']);

    $classA1 = SchoolClass::factory()->create(['school_id' => $schoolA->id, 'name' => 'Class A1']);
    $classA2 = SchoolClass::factory()->create(['school_id' => $schoolA->id, 'name' => 'Class A2']);
    $classB1 = SchoolClass::factory()->create(['school_id' => $schoolB->id, 'name' => 'Class B1']);

    $teacherA1->assignedClasses()->attach($classA1->id);
    $teacherA2->assignedClasses()->attach($classA2->id);
    $teacherB1->assignedClasses()->attach($classB1->id);

    $studentA1 = Student::factory()->create(['school_id' => $schoolA->id, 'school_class_id' => $classA1->id]);
    $studentA2 = Student::factory()->create(['school_id' => $schoolA->id, 'school_class_id' => $classA2->id]);
    $studentB1 = Student::factory()->create(['school_id' => $schoolB->id, 'school_class_id' => $classB1->id]);

    $entryA1 = AttendanceEntry::factory()->create([
        'school_id' => $schoolA->id,
        'school_class_id' => $classA1->id,
        'student_id' => $studentA1->id,
        'status' => AttendanceStatus::Absent,
        'submitted_by' => $teacherA1->id,
    ]);

    $entryA2 = AttendanceEntry::factory()->create([
        'school_id' => $schoolA->id,
        'school_class_id' => $classA2->id,
        'student_id' => $studentA2->id,
        'status' => AttendanceStatus::Absent,
        'submitted_by' => $teacherA2->id,
    ]);

    $entryB1 = AttendanceEntry::factory()->create([
        'school_id' => $schoolB->id,
        'school_class_id' => $classB1->id,
        'student_id' => $studentB1->id,
        'status' => AttendanceStatus::Absent,
        'submitted_by' => $teacherB1->id,
    ]);

    $requestA1 = CorrectionRequest::factory()->create([
        'school_id' => $schoolA->id,
        'attendance_entry_id' => $entryA1->id,
        'requested_by' => $teacherA1->id,
        'original_status' => AttendanceStatus::Absent,
        'proposed_status' => AttendanceStatus::Excused,
        'state' => CorrectionRequestState::Pending,
        'pending_entry_id' => $entryA1->id,
    ]);

    $requestB1 = CorrectionRequest::factory()->create([
        'school_id' => $schoolB->id,
        'attendance_entry_id' => $entryB1->id,
        'requested_by' => $teacherB1->id,
        'original_status' => AttendanceStatus::Absent,
        'proposed_status' => AttendanceStatus::Late,
        'state' => CorrectionRequestState::Pending,
        'pending_entry_id' => $entryB1->id,
    ]);

    return compact(
        'schoolA',
        'schoolB',
        'principalA',
        'teacherA1',
        'teacherA2',
        'principalB',
        'teacherB1',
        'classA1',
        'classA2',
        'classB1',
        'entryA1',
        'entryA2',
        'entryB1',
        'requestA1',
        'requestB1',
    );
}

it('runs feature tests against the MySQL test database', function () {
    expect(DB::getDriverName())->toBe('mysql')
        ->and(DB::getDatabaseName())->toBe('attendance_erp_test');
});

it('redirects unauthenticated guests to login for all protected endpoints', function () {
    $data = createTwoSchoolScenario();

    $this->get(route('teacher.attendance.index'))->assertRedirect(route('login'));
    $this->get(route('teacher.requests.index'))->assertRedirect(route('login'));
    $this->get(route('teacher.corrections.create', $data['entryA1']))->assertRedirect(route('login'));
    $this->post(route('teacher.corrections.store', $data['entryA1']), [
        'proposed_status' => 'present',
        'reason' => 'Guest should never be able to submit this.',
    ])->assertRedirect(route('login'));

    $this->get(route('principal.requests.index'))->assertRedirect(route('login'));
    $this->get(route('principal.requests.history'))->assertRedirect(route('login'));
    $this->post(route('principal.requests.approve', $data['requestA1']))->assertRedirect(route('login'));
    $this->post(route('principal.requests.reject', $data['requestA1']))->assertRedirect(route('login'));
});

it('prevents a teacher from viewing or requesting corrections for another school or an unassigned class', function () {
    $data = createTwoSchoolScenario();
    $teacherA1 = $data['teacherA1'];

    // Another school's class -> 404
    $this->actingAs($teacherA1)
        ->get(route('teacher.attendance.index', ['class_id' => $data['classB1']->id]))
        ->assertNotFound();

    // Unassigned class in same school -> 403
    $this->actingAs($teacherA1)
        ->get(route('teacher.attendance.index', ['class_id' => $data['classA2']->id]))
        ->assertForbidden();

    // Another school's attendance entry -> 404 on GET & POST
    $this->actingAs($teacherA1)
        ->get(route('teacher.corrections.create', $data['entryB1']))
        ->assertNotFound();

    $this->actingAs($teacherA1)
        ->post(route('teacher.corrections.store', $data['entryB1']), [
            'proposed_status' => 'present',
            'reason' => 'Attempting cross-school correction submission.',
        ])
        ->assertNotFound();

    // Unassigned class entry in same school -> 403 on GET & POST
    $this->actingAs($teacherA1)
        ->get(route('teacher.corrections.create', $data['entryA2']))
        ->assertForbidden();

    $this->actingAs($teacherA1)
        ->post(route('teacher.corrections.store', $data['entryA2']), [
            'proposed_status' => 'present',
            'reason' => 'Attempting unassigned class correction submission.',
        ])
        ->assertForbidden();
});

it('prevents a principal from viewing or deciding another school request', function () {
    $data = createTwoSchoolScenario();
    $principalA = $data['principalA'];

    $this->actingAs($principalA)
        ->get(route('principal.requests.index'))
        ->assertOk()
        ->assertSee($data['entryA1']->student->name)
        ->assertDontSee($data['entryB1']->student->name);

    $this->actingAs($principalA)
        ->get(route('principal.requests.confirm', [$data['requestB1'], 'approve']))
        ->assertNotFound();

    $this->actingAs($principalA)
        ->post(route('principal.requests.approve', $data['requestB1']))
        ->assertNotFound();

    $this->actingAs($principalA)
        ->post(route('principal.requests.reject', $data['requestB1']))
        ->assertNotFound();
});

it('enforces role boundaries so teachers cannot decide and principals cannot request corrections', function () {
    $data = createTwoSchoolScenario();

    // Teacher cannot access principal queue or decide requests in same school -> 403
    $this->actingAs($data['teacherA1'])
        ->get(route('principal.requests.index'))
        ->assertForbidden();

    $this->actingAs($data['teacherA1'])
        ->get(route('principal.requests.history'))
        ->assertForbidden();

    $this->actingAs($data['teacherA1'])
        ->post(route('principal.requests.approve', $data['requestA1']))
        ->assertForbidden();

    $this->actingAs($data['teacherA1'])
        ->post(route('principal.requests.reject', $data['requestA1']))
        ->assertForbidden();

    // Principal cannot access teacher attendance or create correction requests -> 403
    $this->actingAs($data['principalA'])
        ->get(route('teacher.attendance.index'))
        ->assertForbidden();

    $this->actingAs($data['principalA'])
        ->get(route('teacher.corrections.create', $data['entryA2']))
        ->assertForbidden();

    $this->actingAs($data['principalA'])
        ->post(route('teacher.corrections.store', $data['entryA2']), [
            'proposed_status' => 'present',
            'reason' => 'Principals must not be allowed to create requests.',
        ])
        ->assertForbidden();
});

it('ignores tampered school_id, class_id, role, and original_status fields in request input', function () {
    $data = createTwoSchoolScenario();

    $this->actingAs($data['teacherA2'])
        ->post(route('teacher.corrections.store', $data['entryA2']), [
            'school_id' => $data['schoolB']->id,
            'school_class_id' => $data['classB1']->id,
            'role' => 'principal',
            'original_status' => 'present',
            'proposed_status' => 'late',
            'reason' => 'Student checked in at the nurse office before arriving in class.',
        ])
        ->assertRedirect(route('teacher.attendance.index', [
            'class_id' => $data['classA2']->id,
            'date' => $data['entryA2']->date->toDateString(),
        ]));

    $created = CorrectionRequest::query()
        ->where('attendance_entry_id', $data['entryA2']->id)
        ->firstOrFail();

    expect($created->school_id)->toBe($data['schoolA']->id)
        ->and($created->original_status)->toBe(AttendanceStatus::Absent)
        ->and($created->proposed_status)->toBe(AttendanceStatus::Late)
        ->and($created->requested_by)->toBe($data['teacherA2']->id);
});

it('renders custom 403 and 404 error pages', function () {
    $data = createTwoSchoolScenario();

    $this->actingAs($data['teacherA1'])
        ->get(route('teacher.attendance.index', ['class_id' => $data['classA2']->id]))
        ->assertForbidden()
        ->assertSee('403')
        ->assertSee('You do not have permission to view this page');

    $this->actingAs($data['teacherA1'])
        ->get(route('teacher.attendance.index', ['class_id' => $data['classB1']->id]))
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('The requested record could not be found');
});
