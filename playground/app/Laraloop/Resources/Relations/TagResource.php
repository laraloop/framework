<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class TagResource extends Resource
{
    protected static string $key = 'app:resource:tags';

    protected static string $slug = 'relation-tags';

    protected static string $model = Tag::class;

    public function label(): string
    {
        return 'Tags';
    }

    public function recordTitle(Model $record): string
    {
        return 'Tag: '.$record->getAttribute('name');
    }

    public function table(): Table
    {
        return Table::make()->columns([TextColumn::make('name')->sortable(), TextColumn::make('description')])->rowActions([ViewAction::make()])->defaultSort('name');
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([TextEntry::make('name'), TextEntry::make('description')]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make();
    }
}
