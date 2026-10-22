<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, Post $post): bool
    {
        return $post->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can_manage_posts && $post->user_id === $user->id;
    }
}
