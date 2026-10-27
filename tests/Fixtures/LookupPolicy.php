<?php

namespace Laraloop\Tests\Fixtures;

class LookupPolicy extends CommentPolicy
{
    public function create(User $user): bool
    {
        return $user->manage_comments !== false;
    }

    public function update(User $user, LookupComment $record): bool
    {
        return $record->tenant === $user->id && $this->create($user);
    }
}
