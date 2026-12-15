<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAttendance(User $user, SchoolClass $schoolClass): bool
    {
        return $user->isTeacher()
            && $user->school_id === $schoolClass->school_id
            && $user->teachesClass($schoolClass);
    }
}
