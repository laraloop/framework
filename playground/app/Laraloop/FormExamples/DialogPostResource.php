<?php

declare(strict_types=1);

namespace App\Laraloop\FormExamples;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\CommentResource;
use App\Laraloop\PostResource;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\Section;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

class DialogPostResource extends PostResource
{
    protected static string $key = 'app:resource:form-dialog-posts';

    protected static string $slug = 'form-dialog-posts';

    public function label(): string
    {
        return __('Dialog posts');
    }

    public function table(): Table
    {
        return parent::table()->standaloneActions([CreateAction::make()->dialog()->icon('laraloop:create')])
            ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), PostActions::feature(), PostActions::publish(), EditAction::make()->dialog()->icon('laraloop:edit')]);
    }

    public function form(FormContext $context): Form
    {
        return parent::form($context)->schema([
            Tabs::make('post')->schema([
                Tab::make('content')->label(__('Content'))->schema([
                    Section::make('title')->label(__('Post content'))->description(__('This is the same Resource Form on the full page and in the Dialog. Changes are only stored when you save.'))->schema([
                        $this->titleField()->description(__('Use a clear title to identify this post in tables and related record lookups.')),
                    ]),
                ]),
                Tab::make('publication')->label(__('Publication'))->schema([
                    Section::make('status')->label(__('Publication status'))->description(__('Choose whether the post is a draft or is available for publication. A change can remove this record from the current table filters.'))->schema([
                        Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->rules(['required']),
                    ]),
                    Section::make('schedule')->label(__('Schedule'))->description(__('The publication date is optional and uses a calendar date without a time zone. Clearing it preserves the other values in this Form.'))->schema([
                        Date::make('published_on')->label(__('Published on'))->rules(['nullable']),
                    ]),
                    Section::make('visibility')->label(__('Visibility'))->description(__('Featured posts can be highlighted by the host application. Saving rereads the existing table without changing its search, sorting or pagination.'))->schema([
                        Checkbox::make('is_featured')->label(__('Featured')),
                    ]),
                ]),
            ]),
        ]);
    }

    public function relations(): array
    {
        return [HasMany::make('comments')->label(__('Comments'))->resource(CommentResource::class, 'moderation')
            ->table(fn (Table $table): Table => $table->standaloneActions([CreateAction::make()->dialog()])
                ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->dialog()->icon('laraloop:edit')])
                ->defaultSort('body')->pagination(10, [10, 25, 50]))];
    }
}
