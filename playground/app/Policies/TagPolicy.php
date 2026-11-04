<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, Tag $tag): bool
    {
        return $tag->user_id === $user->id && $tag->linkable;
    }
}
