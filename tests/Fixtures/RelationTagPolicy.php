<?php

namespace Laraloop\Tests\Fixtures;

class RelationTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->view_tags !== false;
    }

    public function view(User $user, RelationTag $tag): bool
    {
        return $tag->linkable && $user->read_tags !== false;
    }

    public function update(User $user, RelationTag $tag): bool
    {
        return false;
    }
}
