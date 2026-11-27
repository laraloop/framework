<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Posts;

use App\Models\Post;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BadgeListEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\DateTimeEntry;
use Laraloop\Details\Entries\NumberEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Details\Entries\TimeEntry;
use Laraloop\Forms\Fields\CheckboxList;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\DateTime;
use Laraloop\Forms\Fields\MultiSelect;
use Laraloop\Forms\Fields\Number;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Fields\Time;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Columns\BadgeListColumn;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\DateTimeColumn;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Columns\TimeColumn;
use Laraloop\Tables\Filters\DateFilter;
use Laraloop\Tables\Filters\DateTimeFilter;
use Laraloop\Tables\Filters\NumberFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\TextFilter;
use Laraloop\Tables\Filters\TimeFilter;
use Laraloop\Tables\Table;

class PrimitivePostResource extends PostResource
{
    protected static string $key = 'app:resource:primitive-posts';

    protected static string $slug = 'primitive-posts';

    public function label(): string
    {
        return __('demo.primitive_posts');
    }

    /** @return array<int|string, string> */
    private function channelOptions(): array
    {
        return ['web' => __('demo.channel_web'), 'email' => __('demo.channel_email'), 'social' => __('demo.channel_social'), 'print' => __('demo.channel_print'), '0' => __('demo.channel_other'), 'audio' => __('demo.channel_audio')];
    }

    /** @return array<int|string, string> */
    private function audienceOptions(): array
    {
        return ['readers' => __('demo.audience_readers'), 'members' => __('demo.audience_members'), 'partners' => __('demo.audience_partners'), 'staff' => __('demo.audience_staff')];
    }

    private function setQuantity(): Action
    {
        return Action::make('set-quantity')->label(__('demo.set_quantity'))->authorize('update')
            ->form(Form::make()->schema([Number::make('quantity')->label(__('demo.quantity'))->integer()->min(0)->rules(['required'])]))
            ->fillForm(fn (Post $record): array => ['quantity' => $record->quantity])
            ->action(function (Post $record, array $data): void {
                $record->update($data);
            });
    }

    public function table(): Table
    {
        return Table::make()->searchable(['title', 'description'])->standaloneActions([CreateAction::make()])
            ->rowAction('edit-panel')->bulkActions([parent::table()->getBulkActions()['feature-selected']])
            ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit'),
                EditAction::make('edit-dialog')->label(__('demo.edit_dialog'))->placement('menu')->dialog(),
                EditAction::make('edit-panel')->label(__('demo.edit_panel'))->placement('menu')->panel(), $this->setQuantity()])
            ->columns([TextColumn::make('title')->label(__('demo.title'))->minWidth(180),
                NumberColumn::make('quantity')->label(__('demo.quantity'))->sortable(),
                NumberColumn::make('rating')->label(__('demo.rating')),
                BadgeListColumn::make('channels')->label(__('demo.channels'))->options($this->channelOptions())->width(240)->overflow(maxVisibleItems: 2),
                BadgeListColumn::make('audiences')->label(__('demo.audiences'))->options($this->audienceOptions())->minWidth(180),
                DateColumn::make('published_on')->label(__('demo.published_on')),
                DateTimeColumn::make('published_at')->label(__('demo.published_at'))->timezone('Europe/Zurich')->minWidth(200),
                TimeColumn::make('opens_at')->label(__('demo.opens_at')),
            ])->filters([
                TextFilter::make('title')->label(__('demo.title'))->operators([Operator::CONTAINS, Operator::NOT_CONTAINS, Operator::IS, Operator::IS_NOT, Operator::STARTS_WITH, Operator::ENDS_WITH, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                NumberFilter::make('quantity')->label(__('demo.quantity'))->integer()->min(0)->operators([Operator::IS, Operator::IS_NOT, Operator::GREATER_THAN, Operator::GREATER_THAN_OR_EQUAL, Operator::LESS_THAN, Operator::LESS_THAN_OR_EQUAL, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                NumberFilter::make('rating')->label(__('demo.rating'))->min(0)->max(5)->units(__('demo.rating_units'))->operators([Operator::IS, Operator::IS_NOT, Operator::GREATER_THAN, Operator::GREATER_THAN_OR_EQUAL, Operator::LESS_THAN, Operator::LESS_THAN_OR_EQUAL, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                DateFilter::make('published_on')->label(__('demo.published_on'))->operators([Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                DateTimeFilter::make('published_at')->label(__('demo.published_at'))->timezone('Europe/Zurich')->operators([Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER, Operator::IS_NULL, Operator::IS_NOT_NULL]),
                TimeFilter::make('opens_at')->label(__('demo.opens_at'))->operators([Operator::IS, Operator::IS_NOT, Operator::BEFORE, Operator::AFTER, Operator::IS_NULL, Operator::IS_NOT_NULL]),
            ])->defaultSort('title');
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([Text::make('title')->label(__('demo.title'))->rules(['required', 'max:200']),
            Textarea::make('description')->label(__('demo.description'))->rows(4)->rules(['nullable', 'max:2000']),
            Number::make('quantity')->label(__('demo.quantity'))->integer()->min(0)->rules(['required']),
            Number::make('rating')->label(__('demo.rating'))->min(0)->max(5)->step(0.5)->rules(['nullable']),
            MultiSelect::make('channels')->label(__('demo.channels'))->description(__('demo.channels_description'))->labelTooltip(__('demo.channels_tooltip'))->options($this->channelOptions())->rules(['max:5']),
            CheckboxList::make('audiences')->label(__('demo.audiences'))->description(__('demo.audiences_description'))->options($this->audienceOptions())->rules(['max:3']),
            Date::make('published_on')->label(__('demo.published_on'))->min('2026-01-01')->max('2027-12-31')->rules(['nullable']),
            DateTime::make('published_at')->label(__('demo.published_at'))->description(__('demo.published_at_description'))->timezone('Europe/Zurich')->presentation('adaptive-bottom-sheet')->hourFormat('24h')->timeOptionInterval(15)->min('2026-01-01T00:00:00')->max('2027-12-31T23:00:00')->rules(['nullable']),
            Time::make('opens_at')->label(__('demo.opens_at'))->description(__('demo.opens_at_description'))->hasSeconds(false)->hourFormat('24h')->min('00:00:00')->max('23:00:00')->rules(['nullable']),
        ]);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make(), $this->setQuantity()])->schema([
            TextEntry::make('title')->label(__('demo.title')),
            TextEntry::make('description')->label(__('demo.description')),
            NumberEntry::make('quantity')->label(__('demo.quantity')),
            NumberEntry::make('rating')->label(__('demo.rating'))->formatUsing(fn ($value) => $value === null ? null : $value.' / 5'),
            BadgeListEntry::make('channels')->label(__('demo.channels'))->options($this->channelOptions())->overflow(maxVisibleItems: 2),
            BadgeListEntry::make('audiences')->label(__('demo.audiences'))->options($this->audienceOptions()),
            DateEntry::make('published_on')->label(__('demo.published_on')),
            DateTimeEntry::make('published_at')->label(__('demo.published_at'))->timezone('Europe/Zurich'),
            TimeEntry::make('opens_at')->label(__('demo.opens_at')),
        ]);
    }
}
