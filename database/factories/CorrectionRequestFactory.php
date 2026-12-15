<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Enums\CorrectionRequestState;
use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorrectionRequest>
 */
class CorrectionRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'attendance_entry_id' => AttendanceEntry::factory(),
            'requested_by' => User::factory()->teacher(),
            'original_status' => AttendanceStatus::Absent,
            'proposed_status' => AttendanceStatus::Excused,
            'reason' => 'Parent submitted a signed medical note for the morning absence.',
            'state' => CorrectionRequestState::Pending,
            'pending_entry_id' => fn (array $attributes) => $attributes['attendance_entry_id'],
            'requested_at' => now(),
        ];
    }
}
