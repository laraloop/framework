<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Models\Comment;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BooleanEntry;
use Laraloop\Details\Entries\DateEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\DateColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Table;

class CommentResource extends Resource
{
    protected static string $key = 'app:resource:comments';

    protected static string $slug = 'comments';

    protected static string $model = Comment::class;

    public function label(): string
    {
        return __('Comments');
    }

    public function table(): Table
    {
        return Table::make()->columns([
            TextColumn::make('body')->label(__('Comment'))->sortable(),
            DateColumn::make('created_at')->label(__('Created on'))->sortable(),
        ])->searchable(['body'])->filters([BooleanFilter::make('approved')])->defaultSort('created_at', 'desc');
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([TextEntry::make('body')->label(__('Comment')), DateEntry::make('created_at')->label(__('Created on')), BooleanEntry::make('approved')->label(__('Approved'))]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make();
    }
}
