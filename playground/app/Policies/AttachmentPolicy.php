<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;

class AttachmentPolicy
{
    public function create(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function update(User $user, Attachment $record): bool
    {
        return $user->can_manage_posts && $record->user_id === $user->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, Attachment $record): bool
    {
        return $record->user_id === $user->id;
    }
}
