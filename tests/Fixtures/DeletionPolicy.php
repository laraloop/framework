<?php

namespace Laraloop\Tests\Fixtures;

class DeletionPolicy extends PostPolicy
{
    public function delete(User $user, Post $record): bool
    {
        return $user->delete_records !== false && ! str_starts_with($record->title, 'denied');
    }

    public function restore(User $user, Post $record): bool
    {
        return $user->restore_records !== false && ! str_starts_with($record->title, 'denied');
    }

    public function forceDelete(User $user, Post $record): bool
    {
        return $user->force_records !== false && ! str_starts_with($record->title, 'denied');
    }
}
