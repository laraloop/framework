<?php

namespace Laraloop\Tests\Fixtures;

class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->view_comments !== false;
    }

    public function view(User $user, Comment $comment): bool
    {
        return $comment->body !== 'hidden-link';
    }
}
