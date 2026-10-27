<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Table;

class CommentResource extends \Laraloop\Resources\Resource
{
    protected static string $key = 'tests:comments';

    protected static string $slug = 'comments';

    protected static string $model = Comment::class;

    public static int $tableCalls = 0;

    public static int $actionCalls = 0;

    public function label(): string
    {
        return 'Comments';
    }

    public function table(): Table
    {
        self::$tableCalls++;

        return Table::make()->columns([TextColumn::make('body')->sortable()])->searchable(['body'])->filters([BooleanFilter::make('approved')])->defaultSort('body')->pagination(10, [10, 25]);
    }

    public function actions(): array
    {
        self::$actionCalls++;

        return [];
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([TextEntry::make('body')]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make();
    }
}
