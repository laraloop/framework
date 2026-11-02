<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Notes;

use App\Models\Note;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Tables\Table;

class NoteResource extends Resource
{
    protected static string $key = 'app:notes';

    protected static string $slug = 'notes';

    protected static string $model = Note::class;

    public function label(): string
    {
        return __('demo.notes');
    }

    public function table(): Table
    {
        return Table::make()->standaloneActions([
            CreateAction::make()->icon('laraloop:create'),
        ])->rowActions([
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            EditAction::make()->icon('laraloop:edit'),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ])->bulkActions([
            DeleteAction::make('delete-selected'),
            RestoreAction::make('restore-selected'),
            ForceDeleteAction::make('force-delete-selected'),
        ])->columns([TextColumn::make('title')->label(__('demo.title'))->sortable()])
            ->searchable(['title'])->filters([TrashedFilter::make()->quickFilter()])->defaultSort('title')->pagination(10);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->actions($context->operation === 'edit' ? [
            DeleteAction::make(),
        ] : [])->schema([Text::make('title')->label(__('demo.title'))->rules(['required', 'string', 'max:255'])]);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([
            EditAction::make()->icon('laraloop:edit')->primary(),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ])->schema([TextEntry::make('title')->label(__('demo.title'))]);
    }
}
