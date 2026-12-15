<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceEntry;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceEntry>
 */
class AttendanceEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_class_id' => SchoolClass::factory(),
            'student_id' => Student::factory(),
            'date' => now()->toDateString(),
            'status' => AttendanceStatus::Present,
            'submitted_by' => User::factory()->teacher(),
            'submitted_at' => now(),
        ];
    }
}
