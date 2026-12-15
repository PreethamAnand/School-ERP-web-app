<?php

namespace App\Policies;

use App\Models\AttendanceEntry;
use App\Models\CorrectionRequest;
use App\Models\User;

class CorrectionRequestPolicy
{
    public function viewAnyForTeacher(User $user): bool
    {
        return $user->isTeacher();
    }

    public function viewAnyForPrincipal(User $user): bool
    {
        return $user->isPrincipal();
    }

    public function create(User $user, AttendanceEntry $entry): bool
    {
        return $user->isTeacher()
            && $user->school_id === $entry->school_id
            && $user->teachesClass($entry->school_class_id);
    }

    public function decide(User $user, CorrectionRequest $correctionRequest): bool
    {
        return $user->isPrincipal()
            && $user->school_id === $correctionRequest->school_id;
    }
}
