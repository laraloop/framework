<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\Entries\PostStatusEntry;
use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\BooleanColumn;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Filters\DateRangeFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Table;

class PostResource extends Resource
{
    protected static string $key = 'app:resource:posts';

    protected static string $slug = 'posts';

    protected static string $model = Post::class;

    public function label(): string
    {
        return __('Posts');
    }

    public function icon(): ?string
    {
        return 'app:posts';
    }

    public function table(): Table
    {
        return Table::make()->standaloneActions([
            CreateAction::make()->icon('laraloop:create'),
            Action::make('new-draft')->label(__('New draft'))->authorize('createDraft')
                ->form(Form::make()->schema([Text::make('title')->label(__('Title'))->rules(['required', 'max:200'])]))->fillForm(['title' => ''])
                ->action(function (array $data): void {
                    Post::create(['title' => $data['title'], 'status' => 'draft']);
                })
                ->successMessage(__('Draft created.')),
            Action::make('open-host')->label(__('Open host'))->authorize('viewAny')->url('/host'),
        ])->rowActions([
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            EditAction::make()->icon('laraloop:edit'),
            PostActions::feature(),
            PostActions::publish(),
        ])->bulkActions([
            Action::make('publish-many')->label(__('Publish selected'))->authorize('publishMany')->applicableWhen(fn (Post $record): bool => $record->status === 'draft')->skipUnauthorizedRecords()->requiresConfirmation()
                ->action(function (Collection $records, array $data): void {
                    foreach ($records as $record) {
                        $record->update(['status' => 'published']);
                    }
                }),
            Action::make('publish-all-selected')->label(__('Publish all selected'))->authorize('publishMany')->applicableWhen(fn (Post $record): bool => $record->status === 'draft')->requiresConfirmation()
                ->action(function (Collection $records, array $data): void {
                    foreach ($records as $record) {
                        $record->update(['status' => 'published']);
                    }
                }),
            Action::make('unpublish-selected')->label(__('Unpublish selected'))->authorize('unpublish')
                ->applicableWhen(fn (Post $record): bool => $record->status === 'published')->requiresConfirmation()
                ->action(function (Collection $records, array $data): void {
                    foreach ($records as $record) {
                        $record->update(['status' => 'draft', 'published_on' => null]);
                    }
                }),
            Action::make('feature-selected')->label(__('Feature selected'))->authorize('feature')->applicableWhen(fn (Post $record): bool => ! $record->is_featured)->action(function (Collection $records, array $data): void {
                foreach ($records as $record) {
                    $record->update(['is_featured' => true]);
                }
            }),
        ])->columns([
            TextColumn::make('title')->label(__('Title'))->sortable(),
            TextColumn::make('status')->label(__('Status'))->formatUsing(fn ($value) => $value === 'published' ? __('Published') : __('Draft')),
            DateColumn::make('published_on')->label(__('Published on'))->sortable(),
            BooleanColumn::make('is_featured')->label(__('Featured')),
        ])->searchable(['title'])->defaultSort('title')->filters([
            $this->statusFilter(),
            BooleanFilter::make('is_featured')->quickFilter()->label(__('Featured')),
            DateRangeFilter::make('published_on')->label(__('Published on'))->operators([Operator::BETWEEN, Operator::NOT_BETWEEN, Operator::IS_NULL, Operator::IS_NOT_NULL]),
        ]);
    }

    protected function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')->quickFilter()->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->operators([Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->actions($context->operation === 'edit' ? [
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            PostActions::publish()->primary(),
        ] : [])->schema([
            $this->titleField(),
            Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->rules(['required']),
            Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
            Checkbox::make('is_featured')->label(__('Featured')),
        ]);
    }

    protected function titleField(): Text
    {
        return Text::make('title')->label(__('Title'))->rules(['required', 'max:200']);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([
            EditAction::make()->icon('laraloop:edit'),
            PostActions::feature(),
            PostActions::publish()->primary(),
            PostActions::remove(),
        ])->schema([
            TextEntry::make('title')->label(__('Title')),
            PostStatusEntry::make('status')->label(__('Status')),
            DateEntry::make('published_on')->label(__('Published on')),
            BooleanEntry::make('is_featured')->label(__('Featured')),
        ]);
    }
}
