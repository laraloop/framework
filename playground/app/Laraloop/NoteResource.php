<?php

declare(strict_types=1);

namespace App\Laraloop;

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
        return __('Notes');
    }

    public function table(): Table
    {
        return Table::make()->columns([TextColumn::make('title')->label(__('Title'))->sortable()])
            ->searchable(['title'])->filters([TrashedFilter::make()])->defaultSort('title')->pagination(10);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([Text::make('title')->label(__('Title'))->rules(['required', 'string', 'max:255'])]);
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([TextEntry::make('title')->label(__('Title'))]);
    }

    public function actions(): array
    {
        return [CreateAction::make()->icon('laraloop:create'), ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit'),
            DeleteAction::make()->onPages('index', 'detail', 'edit'), RestoreAction::make(), ForceDeleteAction::make(),
            DeleteAction::make('delete-selected')->bulk(), RestoreAction::make('restore-selected')->bulk(), ForceDeleteAction::make('force-delete-selected')->bulk()];
    }
}
