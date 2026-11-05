<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Profile;
use App\Models\User;

class ProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, Profile $profile): bool
    {
        return $user->can_view_posts && (bool) $profile->user?->can_access_panel;
    }

    public function create(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function update(User $user, Profile $profile): bool
    {
        return $user->can_manage_posts && (bool) $profile->user?->can_access_panel;
    }
}
