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

    public function view(User $user, Comment $record): bool
    {
        return $record->user_id === $user->id && $record->can_read;
    }
}
