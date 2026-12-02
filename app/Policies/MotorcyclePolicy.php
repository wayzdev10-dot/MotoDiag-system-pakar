<?php

namespace App\Policies;

use App\Models\Motorcycle;
use App\Models\User;

class MotorcyclePolicy
{
    public function view(User $user, Motorcycle $motorcycle): bool
    {
        return $motorcycle->user_id === $user->id;
    }

    public function update(User $user, Motorcycle $motorcycle): bool
    {
        return $motorcycle->user_id === $user->id;
    }

    public function delete(User $user, Motorcycle $motorcycle): bool
    {
        return $motorcycle->user_id === $user->id;
    }

    public function activate(User $user, Motorcycle $motorcycle): bool
    {
        return $motorcycle->user_id === $user->id;
    }
}
