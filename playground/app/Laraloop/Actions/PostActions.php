<?php

declare(strict_types=1);

namespace App\Laraloop\Actions;

use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Form;
use Laraloop\Http\ResourceContext;
use Laraloop\Layouts\FormLayout;

final class PostActions
{
    public static function publish(): Action
    {
        return Action::make('publish')->label(fn (Post $record): string => $record->status === 'draft' ? __('demo.publish') : __('demo.unpublish'))
            ->icon(fn (Post $record): string => $record->status === 'draft' ? 'app:publish' : 'app:unpublish')
            ->authorize(fn (Post $record): string => $record->status === 'draft' ? 'publish' : 'unpublish')->requiresConfirmation()
            ->disabledWhenUnauthorized()
            ->form(fn (Post $record): ?Form => $record->status === 'draft' ? Form::make()->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal-labels')->schema([Date::make('published_on')->label(__('demo.published_on'))->description(__('demo.publication_date_for_this_post'))->rules(['required'])])])]) : null)
            ->fillForm(fn (Post $record): array => ['published_on' => $record->published_on])
            ->action(function (Post $record, array $data): void {
                $publishing = $record->status === 'draft';
                $record->update(['status' => $publishing ? 'published' : 'draft', 'published_on' => $publishing ? $data['published_on'] : null]);
            })->successMessage(__('demo.publication_updated'));
    }

    public static function feature(): Action
    {
        return Action::make('feature')->label(fn (Post $record): string => $record->is_featured ? __('demo.unfeature') : __('demo.feature'))->authorize('feature')->action(function (Post $record, array $data): void {
            $record->update(['is_featured' => ! $record->is_featured]);
        })->successMessage(__('demo.post_updated'));
    }

    public static function remove(): Action
    {
        return Action::make('remove')->label(__('demo.remove'))->destructive()
            ->dialogDescription(__('demo.remove_this_post_from_the_database'))
            ->action(function (Post $record, array $data): RedirectResponse {
                $context = app(ResourceContext::class);
                [$panel, $resource] = $context->resolve(request());
                $record->delete();

                return redirect($context->url($panel, $resource, 'index'));
            })->successMessage(__('demo.post_removed'));
    }
}
