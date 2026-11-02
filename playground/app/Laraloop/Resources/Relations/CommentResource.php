<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Laraloop\Actions\CommentActions;
use App\Laraloop\Actions\PrefixComment;
use App\Laraloop\Resources\Posts\PostResource;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Table;

class CommentResource extends Resource
{
    protected static ?string $titleAttribute = 'body';

    protected static string $key = 'app:resource:comments';

    protected static string $slug = 'comments';

    protected static string $model = Comment::class;

    public function label(): string
    {
        return __('demo.comments');
    }

    public function table(): Table
    {
        return Table::make()->standaloneActions([
            CreateAction::make()->primary(),
        ])->rowActions([
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            EditAction::make()->icon('laraloop:edit'),
            PrefixComment::make(),
            CommentActions::approve(),
        ])->bulkActions([
            Action::make('prefix-selected')->label(__('demo.prefix_comments'))->authorize('update')
                ->form(Form::make()->schema([Text::make('prefix')->label(__('demo.prefix'))->rules(['required', 'string', 'max:30'])]))
                ->action(function (Collection $records, array $data): void {
                    foreach ($records as $record) {
                        $record->update(['body' => $data['prefix'].' '.$record->getAttribute('body')]);
                    }
                }),
            DeleteAction::make('delete-selected'),
        ])->columns([
            TextColumn::make('body')->label(__('demo.comment'))->sortable(),
            DateColumn::make('created_at')->label(__('demo.created_on'))->sortable(),
        ])->searchable(['body'])->filters([BooleanFilter::make('approved')->label(__('demo.approved'))->quickFilter()])->defaultSort('created_at', 'desc');
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([
            EditAction::make()->icon('laraloop:edit')->primary(),
            PrefixComment::make(),
            CommentActions::approve(),
        ])->schema([TextEntry::make('body')->label(__('demo.comment')), DateEntry::make('created_at')->label(__('demo.created_on')), BooleanEntry::make('approved')->label(__('demo.approved'))]);
    }

    public function beforeSave(FormContext $context): void
    {
        if ($context->operation === 'create') {
            $user = $context->request?->user() ?? throw new \LogicException('Comment creation requires an authenticated request.');
            $context->record?->setAttribute('user_id', $user->getAuthIdentifier());
        }
    }

    public function afterSave(FormContext $context): void
    {
        Log::info('Comment saved from Laraloop', [
            'comment_id' => $context->record?->getKey(),
            'operation' => $context->operation,
        ]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->actions($context->operation === 'edit' ? [
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            PrefixComment::make(),
            CommentActions::approve(),
        ] : [])->schema([
            Tabs::make('comment')->schema([
                Tab::make('content')->label(__('demo.content'))->schema([
                    Text::make('body')->label(__('demo.comment'))->rules(['required', 'max:1000']),
                ]),
                Tab::make('post')->label(__('demo.post'))->schema([
                    BelongsTo::make('post')->label(__('demo.post'))->resource(PostResource::class)
                        ->titleAttribute('title')->descriptionAttribute('status')
                        ->description(__('demo.choose_a_published_post'))->labelTooltip(__('demo.only_posts_available_in_this_panel_can_be_selected'))
                        ->placeholder(__('demo.search_posts'))->hasEntriesOnFocus()
                        ->query(fn ($query) => $query->where('status', 'published'))->rules(['required']),
                ]),
            ]),
        ]);
    }
}
