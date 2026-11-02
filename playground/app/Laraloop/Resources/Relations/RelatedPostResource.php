<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\Resources\Posts\ExtendedPostResource;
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
        return __('demo.related_posts');
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->maxWidth(1120)->actions($context->operation === 'edit' ? [ViewAction::make()->icon('laraloop:view')->iconButton(), PostActions::publish()->primary()] : [])->schema([
            Tabs::make('post')->schema([
                Tab::make('content')->label(__('demo.content'))->schema([
                    Section::make('content')->label(__('demo.post_content'))->description(__('demo.the_title_is_also_the_record_url_key'))->schema([
                        FormLayout::make()->schema([
                            FormLayout::make()->direction('horizontal-labels')->schema([
                                $this->titleField()->description(__('demo.the_public_title_of_this_post'))->labelTooltip(__('demo.changing_the_title_also_changes_the_record_url')),
                            ]),
                        ]),
                    ]),
                ]),
                Tab::make('publication')->label(__('demo.publication'))->schema([
                    Grid::make()->columns(['minWidth' => 320, 'max' => 2])->schema([
                        Section::make('publication')->label(__('demo.publishing_settings'))->schema([
                            Grid::make()->columns(['minWidth' => 220, 'max' => 2, 'repeat' => 'fit'])->schema([
                                Select::make('status')->label(__('demo.status'))->description(__('demo.choose_when_the_post_becomes_visible'))->labelTooltip(__('demo.draft_posts_remain_unpublished'))->options(['draft' => __('demo.draft'), 'published' => __('demo.published')])->rules(['required']),
                                Date::make('published_on')->label(__('demo.published_on'))->labelTooltip(__('demo.a_date_without_a_time_zone'))->rules(['nullable']),
                            ]),
                        ]),
                        Section::make('visibility')->label(__('demo.visibility'))->schema([
                            FormLayout::make()->schema([Checkbox::make('is_featured')->label(__('demo.featured'))->description(__('demo.promote_this_post'))]),
                        ]),
                    ]),
                ]),
            ]),
        ]);
    }

    public function relations(): array
    {
        return [
            HasMany::make('comments')->label(__('demo.comments'))->resource(CommentResource::class, registration: 'moderation')
                ->query(fn ($query) => $query->where('approved', true))
                ->table(fn (Table $table): Table => $table->defaultSort('body')->pagination(default: 10, options: [10, 25, 50])),
            HasMany::make('attachments')->label(__('demo.attachment_metadata'))->resource(AttachmentResource::class),
            HasMany::make('unreviewedComments')->label(__('demo.comments_awaiting_review'))->resource(CommentResource::class, registration: 'moderation')
                ->table(Table::make()->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton()])->columns([TextColumn::make('body')->label(__('demo.comment'))->sortable()])),
        ];
    }
}
