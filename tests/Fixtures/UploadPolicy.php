<?php

namespace Laraloop\Tests\Fixtures;

class UploadPolicy extends PostPolicy
{
    public function addUploadRecord(User $user, UploadParent $parent): bool
    {
        return $user->manage_posts !== false;
    }

    public function delete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return $this->update($user, $post);
    }
}
