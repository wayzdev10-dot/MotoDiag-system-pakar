<?php

namespace App\Policies;

use App\Models\Diagnosis;
use App\Models\User;

class DiagnosisPolicy
{
    public function view(User $user, Diagnosis $diagnosis): bool
    {
        return $diagnosis->user_id === $user->id
            && $diagnosis->motorcycle()->withTrashed()->value('user_id') === $user->id;
    }
}
