<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can_view_posts;
    }

    public function view(User $user, Note $note): bool
    {
        return $note->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can_manage_posts;
    }

    public function update(User $user, Note $note): bool
    {
        return $user->can_manage_posts && $this->view($user, $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->update($user, $note);
    }

    public function restore(User $user, Note $note): bool
    {
        return $this->update($user, $note);
    }

    public function forceDelete(User $user, Note $note): bool
    {
        return $this->update($user, $note);
    }
}
