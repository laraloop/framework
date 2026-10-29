<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\Actions\PostActions;
use App\Models\DetailPost;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
/** Structured Form and contextual HasMany CRUD example. */
use Laraloop\Tables\Table;

class RelatedPostResource extends ExtendedPostResource
{
    protected static string $key = 'app:resource:related-posts';

    protected static string $slug = 'related-posts';

    protected static string $model = DetailPost::class;

    public function label(): string
    {
        return __('Related posts');
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->maxWidth(1120)->actions($context->operation === 'edit' ? [ViewAction::make()->icon('laraloop:view')->iconButton(), PostActions::publish()->primary()] : [])->schema([
            Tabs::make('post')->schema([
                Tab::make('content')->label(__('Content'))->schema([
                    Section::make('content')->label(__('Post content'))->description(__('The title is also the record URL key.'))->schema([
                        FormLayout::make()->schema([
                            FormLayout::make()->direction('horizontal-labels')->schema([
                                $this->titleField()->description(__('The public title of this post.'))->labelTooltip(__('Changing the title also changes the record URL.')),
                            ]),
                        ]),
                    ]),
                ]),
                Tab::make('publication')->label(__('Publication'))->schema([
                    Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                        Section::make('publication')->label(__('Publishing settings'))->schema([
                            Grid::make()->columns(['minWidth' => 220, 'max' => 2, 'repeat' => 'fit'])->schema([
                                Select::make('status')->label(__('Status'))->description(__('Choose when the post becomes visible.'))->labelTooltip(__('Draft posts remain unpublished.'))->options(['draft' => __('Draft'), 'published' => __('Published')])->rules(['required']),
                                Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                            ]),
                        ]),
                        Section::make('visibility')->label(__('Visibility'))->schema([
                            FormLayout::make()->schema([Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.'))]),
                        ]),
                    ]),
                ]),
            ]),
        ]);
    }

    public function relations(): array
    {
        return [
            HasMany::make('comments')->label(__('Comments'))->resource(CommentResource::class, registration: 'moderation')
                ->query(fn ($query) => $query->where('approved', true))
                ->table(fn (Table $table): Table => $table->defaultSort('body')->pagination(default: 10, options: [10, 25, 50])),
            HasMany::make('attachments')->label(__('Attachment metadata'))->resource(AttachmentResource::class),
            HasMany::make('unreviewedComments')->label(__('Comments awaiting review'))->resource(CommentResource::class, registration: 'moderation')
                ->table(Table::make()->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton()])->columns([TextColumn::make('body')->label(__('Comment'))->sortable()])),
        ];
    }
}
