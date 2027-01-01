<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Models\Post;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use LaraloopExamples\Paragraph\Entries\ParagraphEntry;
use LaraloopExamples\Paragraph\Fields\Paragraph;

class PostResource extends Resource
{
    protected static string $key = 'fixture:posts';

    protected static string $slug = 'posts';

    protected static string $model = Post::class;

    protected static ?string $titleAttribute = 'title';

    public function label(): string
    {
        return 'Posts';
    }

    public function table(): Table
    {
        return Table::make()->columns([TextColumn::make('title')->label('Title')])
            ->standaloneActions([CreateAction::make()])
            ->rowActions([ViewAction::make(), EditAction::make()]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
            FormLayout::make()->direction('horizontal-labels')->schema([
                Text::make('title')->label('Title')->rules(['required', 'max:200']),
                Paragraph::make('body')->label('Body')->rows(4)
                    ->description('Write two paragraphs to see line breaks in the Detail.')
                    ->labelTooltip('Plain text; HTML is displayed as text.')
                    ->rules(['required', 'max:2000']),
            ]),
        ]);
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([
            TextEntry::make('title')->label('Title'),
            ParagraphEntry::make('body')->label('Body'),
        ])->actions([EditAction::make()]);
    }
}
