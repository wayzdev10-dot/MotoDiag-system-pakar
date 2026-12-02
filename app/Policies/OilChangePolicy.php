<?php

namespace App\Policies;

use App\Models\OilChange;
use App\Models\User;

class OilChangePolicy
{
    public function view(User $user, OilChange $oilChange): bool
    {
        return $oilChange->motorcycle()->withTrashed()->value('user_id') === $user->id;
    }

    public function update(User $user, OilChange $oilChange): bool
    {
        return $this->view($user, $oilChange);
    }

    public function delete(User $user, OilChange $oilChange): bool
    {
        return $this->view($user, $oilChange);
    }
}
