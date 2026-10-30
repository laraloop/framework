<?php

declare(strict_types=1);

namespace App\Laraloop\Actions;

use App\Models\Comment;
use Laraloop\Actions\Action;

final class CommentActions
{
    public static function approve(): Action
    {
        return Action::make('approve')->label(fn (Comment $record): string => $record->approved ? __('demo.unapprove') : __('demo.approve'))
            ->authorize('update')->action(function (Comment $record, array $data): void {
                $record->update(['approved' => ! $record->approved]);
            })->successMessage(__('demo.comment_updated'));
    }
}
