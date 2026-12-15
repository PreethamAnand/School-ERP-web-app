<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\DecisionType;
use App\Enums\UserRole;
use App\Models\AttendanceEntry;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\CorrectionDecisionService;
use App\Services\CorrectionRequestService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $requestService = app(CorrectionRequestService::class);
        $decisionService = app(CorrectionDecisionService::class);
        $password = Hash::make('password');

        $dates = collect(range(4, 0))
            ->map(fn (int $daysAgo): Carbon => Carbon::today()->subDays($daysAgo))
            ->values();

        // School 1: Oakridge Academy
        $oakridge = School::query()->create(['name' => 'Oakridge Academy']);

        $oakridgePrincipal = User::query()->create([
            'school_id' => $oakridge->id,
            'name' => 'Evelyn Harper',
            'email' => 'principal.oakridge@school.test',
            'password' => $password,
            'role' => UserRole::Principal,
            'email_verified_at' => now(),
        ]);

        $oakridgeTeacher1 = User::query()->create([
            'school_id' => $oakridge->id,
            'name' => 'Marcus Vance',
            'email' => 'teacher1.oakridge@school.test',
            'password' => $password,
            'role' => UserRole::Teacher,
            'email_verified_at' => now(),
        ]);

        $oakridgeTeacher2 = User::query()->create([
            'school_id' => $oakridge->id,
            'name' => 'Priya Nair',
            'email' => 'teacher2.oakridge@school.test',
            'password' => $password,
            'role' => UserRole::Teacher,
            'email_verified_at' => now(),
        ]);

        $maple = SchoolClass::query()->create([
            'school_id' => $oakridge->id,
            'name' => 'Grade 5 - Maple',
        ]);
        $birch = SchoolClass::query()->create([
            'school_id' => $oakridge->id,
            'name' => 'Grade 5 - Birch',
        ]);

        $oakridgeTeacher1->assignedClasses()->attach($maple->id);
        $oakridgeTeacher2->assignedClasses()->attach($birch->id);

        $mapleStudents = $this->createStudents($oakridge, $maple, [
            ['M-101', 'Liam Bennett'],
            ['M-102', 'Maya Lin'],
            ['M-103', 'Noah Patel'],
            ['M-104', 'Chloe Brooks'],
            ['M-105', 'Ethan Rivera'],
            ['M-106', 'Zoe Carter'],
        ]);

        $birchStudents = $this->createStudents($oakridge, $birch, [
            ['B-201', 'Lucas Morgan'],
            ['B-202', 'Amina Hassan'],
            ['B-203', 'Owen Gallagher'],
            ['B-204', 'Hannah Cho'],
            ['B-205', 'Caleb Foster'],
            ['B-206', 'Nora Diaz'],
        ]);

        $mapleEntries = $this->seedAttendance($oakridge, $maple, $mapleStudents, $oakridgeTeacher1, $dates, [
            0 => [1 => AttendanceStatus::Absent, 3 => AttendanceStatus::Late],
            1 => [0 => AttendanceStatus::Late, 4 => AttendanceStatus::Absent],
            2 => [2 => AttendanceStatus::Absent],
            3 => [1 => AttendanceStatus::Excused, 5 => AttendanceStatus::Late],
            4 => [0 => AttendanceStatus::Absent, 2 => AttendanceStatus::Late, 4 => AttendanceStatus::Absent],
        ]);

        $birchEntries = $this->seedAttendance($oakridge, $birch, $birchStudents, $oakridgeTeacher2, $dates, [
            0 => [2 => AttendanceStatus::Absent],
            1 => [3 => AttendanceStatus::Late],
            2 => [0 => AttendanceStatus::Absent, 5 => AttendanceStatus::Late],
            3 => [4 => AttendanceStatus::Absent],
            4 => [1 => AttendanceStatus::Late, 3 => AttendanceStatus::Absent],
        ]);

        // Oakridge decided requests (2 approved, 1 rejected)
        $oakDecided1 = $requestService->create(
            $oakridgeTeacher1,
            $mapleEntries[0][1],
            AttendanceStatus::Excused,
            'Parent delivered a signed clinic note explaining the morning dental appointment.',
        );
        $decisionService->decide($oakDecided1, $oakridgePrincipal, DecisionType::Approved, 'Clinic slip verified by front desk.');

        $oakDecided2 = $requestService->create(
            $oakridgeTeacher1,
            $mapleEntries[1][0],
            AttendanceStatus::Present,
            'School bus #4 arrived 12 minutes late due to road construction; homeroom should be marked present.',
        );
        $decisionService->decide($oakDecided2, $oakridgePrincipal, DecisionType::Approved, 'Transport office confirmed late bus arrival.');

        $oakDecided3 = $requestService->create(
            $oakridgeTeacher2,
            $birchEntries[0][2],
            AttendanceStatus::Excused,
            'Student mentioned attending a sibling event, awaiting parent confirmation email.',
        );
        $decisionService->decide($oakDecided3, $oakridgePrincipal, DecisionType::Rejected, 'No parent note or phone verification received within 48 hours.');

        // Oakridge pending requests (3)
        $requestService->create(
            $oakridgeTeacher1,
            $mapleEntries[4][0],
            AttendanceStatus::Excused,
            'Parent emailed fever note at 8:40 AM after attendance was already submitted.',
        );
        $requestService->create(
            $oakridgeTeacher1,
            $mapleEntries[4][2],
            AttendanceStatus::Present,
            'Student was with the nurse for a brief bandage check when roll call happened.',
        );
        $requestService->create(
            $oakridgeTeacher2,
            $birchEntries[4][3],
            AttendanceStatus::Late,
            'Arrived at 8:25 AM with front-office late pass after initially being marked absent.',
        );

        // School 2: Riverdale High
        $riverdale = School::query()->create(['name' => 'Riverdale High']);

        $riverdalePrincipal = User::query()->create([
            'school_id' => $riverdale->id,
            'name' => 'Arthur Pendelton',
            'email' => 'principal.riverdale@school.test',
            'password' => $password,
            'role' => UserRole::Principal,
            'email_verified_at' => now(),
        ]);

        $riverdaleTeacher1 = User::query()->create([
            'school_id' => $riverdale->id,
            'name' => 'Sofia Morales',
            'email' => 'teacher1.riverdale@school.test',
            'password' => $password,
            'role' => UserRole::Teacher,
            'email_verified_at' => now(),
        ]);

        $riverdaleTeacher2 = User::query()->create([
            'school_id' => $riverdale->id,
            'name' => 'David Kim',
            'email' => 'teacher2.riverdale@school.test',
            'password' => $password,
            'role' => UserRole::Teacher,
            'email_verified_at' => now(),
        ]);

        $cedar = SchoolClass::query()->create([
            'school_id' => $riverdale->id,
            'name' => 'Grade 8 - Cedar',
        ]);
        $pine = SchoolClass::query()->create([
            'school_id' => $riverdale->id,
            'name' => 'Grade 8 - Pine',
        ]);

        $riverdaleTeacher1->assignedClasses()->attach($cedar->id);
        $riverdaleTeacher2->assignedClasses()->attach($pine->id);

        $cedarStudents = $this->createStudents($riverdale, $cedar, [
            ['C-301', 'Aria Coleman'],
            ['C-302', 'Julian Park'],
            ['C-303', 'Elena Novak'],
            ['C-304', 'Mason Wright'],
            ['C-305', 'Sana Mirza'],
            ['C-306', 'Theo Jenkins'],
        ]);

        $pineStudents = $this->createStudents($riverdale, $pine, [
            ['P-401', 'Isaac Reed'],
            ['P-402', 'Clara Nguyen'],
            ['P-403', 'Leo Alvarez'],
            ['P-404', 'Ruby Walsh'],
            ['P-405', 'Samuel Okafor'],
            ['P-406', 'Freya Lindqvist'],
        ]);

        $cedarEntries = $this->seedAttendance($riverdale, $cedar, $cedarStudents, $riverdaleTeacher1, $dates, [
            0 => [0 => AttendanceStatus::Absent],
            1 => [2 => AttendanceStatus::Late],
            2 => [4 => AttendanceStatus::Absent],
            3 => [1 => AttendanceStatus::Late, 3 => AttendanceStatus::Absent],
            4 => [0 => AttendanceStatus::Late, 5 => AttendanceStatus::Absent],
        ]);

        $pineEntries = $this->seedAttendance($riverdale, $pine, $pineStudents, $riverdaleTeacher2, $dates, [
            0 => [1 => AttendanceStatus::Late],
            1 => [3 => AttendanceStatus::Absent],
            2 => [0 => AttendanceStatus::Excused],
            3 => [2 => AttendanceStatus::Absent],
            4 => [4 => AttendanceStatus::Absent],
        ]);

        // Riverdale decided requests (1 approved, 1 rejected)
        $rivDecided1 = $requestService->create(
            $riverdaleTeacher1,
            $cedarEntries[0][0],
            AttendanceStatus::Excused,
            'Student represented the school at the regional debate tournament.',
        );
        $decisionService->decide($rivDecided1, $riverdalePrincipal, DecisionType::Approved, 'Verified on athletics & debate roster.');

        $rivDecided2 = $requestService->create(
            $riverdaleTeacher2,
            $pineEntries[1][3],
            AttendanceStatus::Present,
            'Marked absent by mistake; student reported attending second period instead.',
        );
        $decisionService->decide($rivDecided2, $riverdalePrincipal, DecisionType::Rejected, 'First period log shows unexcused absence; second period does not cover homeroom.');

        // Riverdale pending requests (2)
        $requestService->create(
            $riverdaleTeacher1,
            $cedarEntries[4][5],
            AttendanceStatus::Excused,
            'Guardian called the main office reporting a family travel delay this morning.',
        );
        $requestService->create(
            $riverdaleTeacher2,
            $pineEntries[4][4],
            AttendanceStatus::Late,
            'Student signed into the library check-in terminal 10 minutes after first bell.',
        );
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows
     * @return list<Student>
     */
    private function createStudents(School $school, SchoolClass $schoolClass, array $rows): array
    {
        $students = [];
        foreach ($rows as [$rollNo, $name]) {
            $students[] = Student::query()->create([
                'school_id' => $school->id,
                'school_class_id' => $schoolClass->id,
                'roll_no' => $rollNo,
                'name' => $name,
            ]);
        }

        return $students;
    }

    /**
     * @param  list<Student>  $students
     * @param  Collection<int, Carbon>  $dates
     * @param  array<int, array<int, AttendanceStatus>>  $overrides
     * @return array<int, array<int, AttendanceEntry>>
     */
    private function seedAttendance(
        School $school,
        SchoolClass $schoolClass,
        array $students,
        User $submittedBy,
        $dates,
        array $overrides,
    ): array {
        $matrix = [];

        foreach ($dates as $dayIndex => $date) {
            foreach ($students as $studentIndex => $student) {
                $status = $overrides[$dayIndex][$studentIndex] ?? AttendanceStatus::Present;
                $matrix[$dayIndex][$studentIndex] = AttendanceEntry::query()->create([
                    'school_id' => $school->id,
                    'school_class_id' => $schoolClass->id,
                    'student_id' => $student->id,
                    'date' => $date->toDateString(),
                    'status' => $status,
                    'submitted_by' => $submittedBy->id,
                    'submitted_at' => $date->copy()->setTime(8, 35),
                ]);
            }
        }

        return $matrix;
    }
}
