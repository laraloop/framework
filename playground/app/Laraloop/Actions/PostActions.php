<?php

declare(strict_types=1);

namespace App\Laraloop\Actions;

use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Form;
use Laraloop\Layouts\FormLayout;

final class PostActions
{
    public static function publish(): Action
    {
        return Action::make('publish')->label(fn (Post $record): string => $record->status === 'draft' ? __('Publish') : __('Unpublish'))
            ->icon(fn (Post $record): string => $record->status === 'draft' ? 'app:publish' : 'app:unpublish')
            ->authorize(fn (Post $record): string => $record->status === 'draft' ? 'publish' : 'unpublish')->requiresConfirmation()
            ->disabledWhenUnauthorized()
            ->form(fn (Post $record): ?Form => $record->status === 'draft' ? Form::make()->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal-labels')->schema([Date::make('published_on')->label(__('Published on'))->description(__('Publication date for this post.'))->rules(['required'])])])]) : null)
            ->fillForm(fn (Post $record): array => ['published_on' => $record->published_on])
            ->action(function (Post $record, array $data): void {
                $publishing = $record->status === 'draft';
                $record->update(['status' => $publishing ? 'published' : 'draft', 'published_on' => $publishing ? $data['published_on'] : null]);
            })->successMessage(__('Publication updated.'));
    }

    public static function feature(): Action
    {
        return Action::make('feature')->label(fn (Post $record): string => $record->is_featured ? __('Unfeature') : __('Feature'))->authorize('feature')->action(function (Post $record, array $data): void {
            $record->update(['is_featured' => ! $record->is_featured]);
        })->successMessage(__('Post updated.'));
    }

    public static function remove(): Action
    {
        return Action::make('remove')->label(__('Remove'))->destructive()
            ->dialogDescription(__('Remove this post from the database.'))
            ->action(function (Post $record, array $data): RedirectResponse {
                $record->delete();

                return redirect('/admin/posts');
            })->successMessage(__('Post removed.'));
    }
}
