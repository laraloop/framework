<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, User $author): bool
    {
        return $user->can_view_posts && $author->can_access_panel;
    }

    public function addProfile(User $user, User $author): bool
    {
        return $user->can_manage_posts && $author->can_access_panel;
    }

    public function addPost(User $user, User $author): bool
    {
        return $user->can_manage_posts;
    }
}
