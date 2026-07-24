<?php

namespace App\Policies;

use App\Models\FabSetting;
use App\Models\User;

class FabSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, FabSetting $fabSetting): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FabSetting $fabSetting): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, FabSetting $fabSetting): bool
    {
        return false;
    }
}
