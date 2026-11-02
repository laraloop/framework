<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Posts;

use App\Models\Post;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\NumberEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Number;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class PrimitivePostResource extends PostResource
{
    protected static string $key = 'app:resource:primitive-posts';

    protected static string $slug = 'primitive-posts';

    public function label(): string
    {
        return __('demo.primitive_posts');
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
        return Table::make()->standaloneActions([CreateAction::make()])
            ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit'),
                EditAction::make('edit-dialog')->label(__('demo.edit_dialog'))->placement('menu')->dialog(),
                EditAction::make('edit-panel')->label(__('demo.edit_panel'))->placement('menu')->panel(), $this->setQuantity()])
            ->columns([TextColumn::make('title')->label(__('demo.title')),
                NumberColumn::make('quantity')->label(__('demo.quantity'))->sortable(),
                NumberColumn::make('rating')->label(__('demo.rating'))])->defaultSort('title');
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([Text::make('title')->label(__('demo.title'))->rules(['required', 'max:200']),
            Textarea::make('description')->label(__('demo.description'))->rows(4)->rules(['nullable', 'max:2000']),
            Number::make('quantity')->label(__('demo.quantity'))->integer()->min(0)->rules(['required']),
            Number::make('rating')->label(__('demo.rating'))->min(0)->max(5)->step(0.5)->rules(['nullable'])]);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make(), $this->setQuantity()])->schema([
            TextEntry::make('title')->label(__('demo.title')),
            TextEntry::make('description')->label(__('demo.description')),
            NumberEntry::make('quantity')->label(__('demo.quantity')),
            NumberEntry::make('rating')->label(__('demo.rating'))->formatUsing(fn ($value) => $value === null ? null : $value.' / 5'),
        ]);
    }
}
