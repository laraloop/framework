<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function create(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function update(User $user, Comment $record): bool
    {
        return $user->can_manage_posts && $record->user_id === $user->id;
    }

    public function delete(User $user, Comment $record): bool
    {
        return $user->can_manage_posts && $record->user_id === $user->id;
    }

    public function view(User $user, Comment $record): bool
    {
        return $record->user_id === $user->id && $record->can_read;
    }
}
