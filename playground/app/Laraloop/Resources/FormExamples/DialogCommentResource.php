<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\FormExamples;

use App\Laraloop\Resources\Relations\CommentResource;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Tables\Table;

/** Reuses Comment's Typeahead and save hooks in an ordinary Dialog. */
class DialogCommentResource extends CommentResource
{
    protected static ?string $titleAttribute = 'body';

    protected static string $key = 'app:resource:form-dialog-comments';

    protected static string $slug = 'form-dialog-comments';

    public function label(): string
    {
        return __('demo.dialog_comments');
    }

    public function table(): Table
    {
        return parent::table()->standaloneActions([CreateAction::make()->dialog()])
            ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->dialog()->icon('laraloop:edit')]);
    }
}
