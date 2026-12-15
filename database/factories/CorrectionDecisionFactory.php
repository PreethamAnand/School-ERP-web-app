<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Enums\DecisionType;
use App\Models\CorrectionDecision;
use App\Models\CorrectionRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorrectionDecision>
 */
class CorrectionDecisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'correction_request_id' => CorrectionRequest::factory(),
            'decided_by' => User::factory()->principal(),
            'decision' => DecisionType::Approved,
            'note' => 'Verified with front office log.',
            'previous_status' => AttendanceStatus::Absent,
            'resulting_status' => AttendanceStatus::Excused,
            'decided_at' => now(),
        ];
    }
}
