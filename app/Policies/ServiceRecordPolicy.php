<?php

namespace App\Policies;

use App\Models\ServiceRecord;
use App\Models\User;

class ServiceRecordPolicy
{
    public function view(User $user, ServiceRecord $serviceRecord): bool
    {
        return $serviceRecord->motorcycle()->withTrashed()->value('user_id') === $user->id;
    }

    public function update(User $user, ServiceRecord $serviceRecord): bool
    {
        return $this->view($user, $serviceRecord);
    }

    public function delete(User $user, ServiceRecord $serviceRecord): bool
    {
        return $this->view($user, $serviceRecord);
    }
}
