<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function view(User $user, Property $property): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $property->isPublished() || $property->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function update(User $user, Property $property): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager()
            && $property->created_by === $user->id
            && ! $property->isPublished();
    }

    public function delete(User $user, Property $property): bool
    {
        return $user->isAdmin();
    }

    public function publish(User $user, Property $property): bool
    {
        return $user->isAdmin();
    }

    public function unpublish(User $user, Property $property): bool
    {
        return $user->isAdmin();
    }
}
