<?php

namespace App\Policies;

use App\Models\News;
use App\Models\User;

class NewsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function view(User $user, News $news): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $news->isPublished() || $news->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isManager();
    }

    public function update(User $user, News $news): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isManager()
            && $news->created_by === $user->id
            && ! $news->isPublished();
    }

    public function delete(User $user, News $news): bool
    {
        return $user->isAdmin();
    }

    public function publish(User $user, News $news): bool
    {
        return $user->isAdmin();
    }

    public function unpublish(User $user, News $news): bool
    {
        return $user->isAdmin();
    }
}
