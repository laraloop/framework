<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\FormExamples;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\Resources\Posts\PostResource;
use App\Laraloop\Resources\Relations\CommentResource;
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
    protected static ?string $titleAttribute = 'title';

    protected static string $key = 'app:resource:form-dialog-posts';

    protected static string $slug = 'form-dialog-posts';

    public function label(): string
    {
        return __('demo.dialog_posts');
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
                Tab::make('content')->label(__('demo.content'))->schema([
                    Section::make('title')->label(__('demo.post_content'))->description(__('demo.form_description'))->schema([
                        $this->titleField()->description(__('demo.title_description')),
                    ]),
                ]),
                Tab::make('publication')->label(__('demo.publication'))->schema([
                    Section::make('status')->label(__('demo.publication_status'))->description(__('demo.status_description'))->schema([
                        Select::make('status')->label(__('demo.status'))->options(['draft' => __('demo.draft'), 'published' => __('demo.published')])->rules(['required']),
                    ]),
                    Section::make('schedule')->label(__('demo.schedule'))->description(__('demo.schedule_description'))->schema([
                        Date::make('published_on')->label(__('demo.published_on'))->rules(['nullable']),
                    ]),
                    Section::make('visibility')->label(__('demo.visibility'))->description(__('demo.featured_description'))->schema([
                        Checkbox::make('is_featured')->label(__('demo.featured')),
                    ]),
                ]),
            ]),
        ]);
    }

    public function relations(): array
    {
        return [HasMany::make('comments')->label(__('demo.comments'))->resource(CommentResource::class, 'moderation')
            ->table(fn (Table $table): Table => $table->standaloneActions([CreateAction::make()->dialog()])
                ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->dialog()->icon('laraloop:edit')])
                ->defaultSort('body')->pagination(10, [10, 25, 50]))];
    }
}
