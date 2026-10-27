<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;

class LookupResource extends CommentResource
{
    protected static string $key = 'tests:lookup';

    protected static string $slug = 'comments';

    protected static string $model = LookupComment::class;

    public static ?Form $definition = null;

    public function form(FormContext $context): Form
    {
        return self::$definition ?? Form::make()->schema([
            Tabs::make('comment')->schema([
                Tab::make('content')->schema([Text::make('body')->rules(['required'])]),
                Tab::make('parent')->schema([
                    BelongsTo::make('post')->label('Post')->resource(RelationResource::class, 'target')->titleAttribute('title')->descriptionAttribute('status')
                        ->hasEntriesOnFocus()->optionsLimit(3)->query(fn ($q) => $q->where('status', 'published'))->rules(['required']),
                ]),
            ]),
        ]);
    }
}
