<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Entries\PostStatusEntry;
use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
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
use Laraloop\Layouts\FormLayout;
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

    public function actions(): array
    {
        return [
            CreateAction::make()->icon('laraloop:create'),
            ViewAction::make()->icon('laraloop:view')->iconButton()->onPages('index', 'edit'),
            EditAction::make()->icon('laraloop:edit'),
            Action::make('feature')->label(__('Feature'))->action(function (Post $record, array $data): void {
                $record->update(['is_featured' => true]);
            })->successMessage(__('Post featured.')),
            Action::make('publish')->label(__('Publish'))->icon('app:publish')->authorize('publish')
                ->disabledWhenUnauthorized()->onPages('index', 'detail', 'edit')
                ->form(Form::make()->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal-labels')->schema([Date::make('published_on')->label(__('Published on'))->description(__('Publication date for this post.'))->rules(['required'])])])]))
                ->fillForm(fn (Post $record): array => ['published_on' => $record->published_on])
                ->action(function (Post $record, array $data): void {
                    $record->update(['status' => 'published', 'published_on' => $data['published_on']]);
                })->successMessage(__('Post published.')),
            Action::make('publish-many')->label(__('Publish selected'))->bulk()->authorize('publishMany')->skipUnauthorizedRecords()->requiresConfirmation()
                ->action(function (Collection $records, array $data): void {
                    foreach ($records as $record) {
                        $record->update(['status' => 'published']);
                    }
                }),
            Action::make('publish-all-selected')->label(__('Publish all selected'))->bulk()->authorize('publishMany')->requiresConfirmation()
                ->action(function (Collection $records, array $data): void {
                    foreach ($records as $record) {
                        $record->update(['status' => 'published']);
                    }
                }),
            Action::make('feature-selected')->label(__('Feature selected'))->bulk()->action(function (Collection $records, array $data): void {
                foreach ($records as $record) {
                    $record->update(['is_featured' => true]);
                }
            }),
            Action::make('new-draft')->label(__('New draft'))->standalone()->authorize('createDraft')
                ->form(Form::make()->schema([Text::make('title')->label(__('Title'))->rules(['required', 'max:200'])]))->fillForm(['title' => ''])
                ->action(function (array $data): void {
                    Post::create(['title' => $data['title'], 'status' => 'draft']);
                })
                ->successMessage(__('Draft created.')),
            Action::make('open-host')->label(__('Open host'))->standalone()->authorize('viewAny')->url('/host'),
            Action::make('remove')->label(__('Remove'))->onPages('detail')->destructive()
                ->dialogDescription(__('Remove this post from the database.'))
                ->action(function (Post $record, array $data): RedirectResponse {
                    $record->delete();

                    return redirect('/admin/posts');
                })->successMessage(__('Post removed.')),
        ];
    }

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
        return Table::make()->columns([
            TextColumn::make('title')->label(__('Title'))->sortable(),
            TextColumn::make('status')->label(__('Status'))->formatUsing(fn ($value) => $value === 'published' ? __('Published') : __('Draft')),
            DateColumn::make('published_on')->label(__('Published on'))->sortable(),
            BooleanColumn::make('is_featured')->label(__('Featured')),
        ])->searchable(['title'])->defaultSort('title')->filters([
            $this->statusFilter(),
            BooleanFilter::make('is_featured')->label(__('Featured')),
            DateRangeFilter::make('published_on')->label(__('Published on'))->operators([Operator::BETWEEN, Operator::NOT_BETWEEN, Operator::IS_NULL, Operator::IS_NOT_NULL]),
        ]);
    }

    protected function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->operators([Operator::IS, Operator::IS_NOT, Operator::IS_ONE_OF, Operator::IS_NOT_ONE_OF]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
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
        return Detail::make()->schema([
            TextEntry::make('title')->label(__('Title')),
            PostStatusEntry::make('status')->label(__('Status')),
            DateEntry::make('published_on')->label(__('Published on')),
            BooleanEntry::make('is_featured')->label(__('Featured')),
        ]);
    }
}
