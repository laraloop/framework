<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\BooleanColumn;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class PostResource extends Resource
{
    protected static string $key = 'tests:posts';

    protected static string $slug = 'posts';

    protected static string $model = Post::class;

    public function label(): string
    {
        return app()->getLocale() === 'it' ? 'Articoli' : 'Posts';
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([Text::make('title')->rules(['required', 'max:200']), Select::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->rules(['required']), Date::make('published_on')->rules(['nullable']), Checkbox::make('is_featured'), Text::make('creation_note')->rules(['nullable'])->onlyOnCreate()]);
    }

    public function table(): Table
    {
        return Table::make()->standaloneActions([CreateAction::make()->icon('laraloop:create')])->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit')])->columns([TextColumn::make('title'), DateColumn::make('published_on'), BooleanColumn::make('is_featured')]);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make()->icon('laraloop:edit')])->schema([TextEntry::make('title'), DateEntry::make('published_on'), BooleanEntry::make('is_featured')]);
    }
}
