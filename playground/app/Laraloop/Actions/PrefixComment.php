<?php

declare(strict_types=1);

namespace App\Laraloop\Actions;

use App\Models\Comment;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;

final class PrefixComment
{
    public static function make(): Action
    {
        return Action::make('prefix')->label(__('demo.prefix_comment'))->authorize('update')
            ->form(Form::make()->schema([Text::make('prefix')->label(__('demo.prefix'))->rules(['required', 'string', 'max:30'])]))
            ->action(function (Comment $record, array $data): void {
                $record->update(['body' => $data['prefix'].' '.$record->body]);
            });
    }
}
