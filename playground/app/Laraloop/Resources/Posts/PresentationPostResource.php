<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Posts;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BadgeEntry;
use Laraloop\Details\Entries\BadgeListEntry;
use Laraloop\Details\Entries\DateTimeEntry;
use Laraloop\Details\Entries\ImageEntry;
use Laraloop\Details\Entries\LinkEntry;
use Laraloop\Details\Entries\TimestampEntry;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Tokenizer;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Columns\BadgeColumn;
use Laraloop\Tables\Columns\BadgeListColumn;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tables\Columns\LinkColumn;
use Laraloop\Tables\Columns\TimestampColumn;
use Laraloop\Tables\Table;

class PresentationPostResource extends PostResource
{
    protected static string $key = 'app:resource:presentation-posts';

    protected static string $slug = 'presentation-posts';

    public function label(): string
    {
        return __('demo.presentation_posts');
    }

    /** @return array<int|string, string> */
    private function channelOptions(): array
    {
        return ['web' => __('demo.channel_web'), 'email' => __('demo.channel_email'), 'social' => __('demo.channel_social'), 'print' => __('demo.channel_print'), '0' => __('demo.channel_other'), 'audio' => __('demo.channel_audio')];
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
            Text::make('title')->label(__('demo.title'))->rules(['required', 'max:200']),
            Tokenizer::make('channels')->label(__('demo.channels'))->options($this->channelOptions())->description(__('demo.channels_description'))->labelTooltip(__('demo.channels_tooltip'))->rules(['nullable', 'max:5']),
            Tokenizer::make('keywords')->label(__('demo.keywords'))->hasCreate()->options(['review' => __('demo.keyword_review'), 'release' => __('demo.keyword_release')])->description(__('demo.keywords_description'))->rules(['nullable', 'max:8']),
        ]);
    }

    public function table(): Table
    {
        return Table::make()->searchable(['title'])->defaultSort('title')
            ->standaloneActions([CreateAction::make(), CreateAction::make('create-dialog')->primary(false)->label(__('demo.create_dialog'))->dialog()->placement('menu')])
            ->rowAction('edit-panel')->bulkActions([parent::table()->getBulkActions()['feature-selected']])
            ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), ViewAction::make('view-panel')->label(__('demo.view_panel'))->panel()->placement('menu'), EditAction::make('edit-panel')->label(__('demo.edit_panel'))->panel(), EditAction::make('edit-dialog')->label(__('demo.edit_dialog'))->dialog()->placement('menu')])
            ->columns([
                LinkColumn::make('title')->label(__('demo.title'))->url(fn ($value, Model $record) => '/admin/posts/'.$record->getRouteKey())->minWidth(200),
                BadgeColumn::make('status')->label(__('demo.status'))->options(['draft' => __('demo.draft'), 'published' => __('demo.published')])->variant(fn ($value) => $value === 'published' ? 'success' : 'neutral')->icon(fn ($value) => $value === 'published' ? 'laraloop:view' : null),
                ImageColumn::make('description')->label(__('demo.preview_image'))->src(fn ($value, Model $record) => $record->getAttribute('is_featured') ? '/images/presentation-example.svg' : null)->alt(__('demo.preview_image_alt'))->imageWidth(80)->ratio(2)->fit('contain')->width(140),
                BadgeListColumn::make('keywords')->label(__('demo.keywords'))->minWidth(160),
                TimestampColumn::make('created_at')->label(__('demo.created_on'))->isLive()->minWidth(170),
                TimestampColumn::make('updated_at')->label(__('demo.updated_on'))->format('date_time')->minWidth(170),
            ]);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make()])->schema([
            LinkEntry::make('title')->label(__('demo.title'))->url(fn ($value, Model $record) => '/admin/posts/'.$record->getRouteKey())->openInNewTab(),
            BadgeEntry::make('status')->label(__('demo.status'))->options(['draft' => __('demo.draft'), 'published' => __('demo.published')])->variant(fn ($value) => $value === 'published' ? 'success' : 'neutral'),
            ImageEntry::make('description')->label(__('demo.preview_image'))->src(fn ($value, Model $record) => $record->getAttribute('is_featured') ? '/images/presentation-example.svg' : null)->alt(__('demo.preview_image_alt'))->imageWidth(160)->ratio(2)->fit('contain'),
            BadgeListEntry::make('channels')->label(__('demo.channels'))->options($this->channelOptions()),
            BadgeListEntry::make('keywords')->label(__('demo.keywords')),
            TimestampEntry::make('created_at')->label(__('demo.created_on'))->isLive(),
            TimestampEntry::make('updated_at')->label(__('demo.updated_on'))->format('date_time'),
            DateTimeEntry::make('published_at')->label(__('demo.published_at'))->timezone('Europe/Zurich'),
        ]);
    }
}
