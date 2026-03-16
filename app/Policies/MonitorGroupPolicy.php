<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MonitorGroup;
use App\Models\User;

class MonitorGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MonitorGroup $monitorGroup): bool
    {
        return $monitorGroup->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MonitorGroup $monitorGroup): bool
    {
        return $monitorGroup->user_id === $user->id;
    }

    public function delete(User $user, MonitorGroup $monitorGroup): bool
    {
        return $monitorGroup->user_id === $user->id;
    }
}
