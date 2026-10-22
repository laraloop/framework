<?php

namespace Laraloop\Tests\Fixtures;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->view_posts !== false;
    }

    public function view(User $user, Post $post): bool
    {
        return $post->user_id === $user->id && $user->read_posts !== false;
    }

    public function create(User $user): bool
    {
        return $user->manage_posts !== false;
    }

    public function update(User $user, Post $post): bool
    {
        return $post->user_id === $user->id && $user->manage_posts !== false;
    }
}
