<?php

namespace Laraloop\Tests\Fixtures;

use Closure;
use Laraloop\Forms\Fields\BelongsToMany;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

class RelationFieldResource extends PostResource
{
    protected static string $key = 'tests:relation-fields';

    protected static string $model = RelationFieldPost::class;

    public static array $related = [];

    public function relations(): array
    {
        return self::$related;
    }

    public static ?Form $definition = null;

    public static ?Closure $before = null;

    public static ?Closure $after = null;

    public static function tags(string $name = 'tags'): BelongsToMany
    {
        return BelongsToMany::make($name)->resource(RelationTagResource::class, 'target')->titleAttribute('name')->descriptionAttribute('description')
            ->query(fn ($q) => $q->where('active', true))->hasEntriesOnFocus();
    }

    public function form(FormContext $context): Form
    {
        return self::$definition ?? Form::make()->schema([Text::make('title')->rules(['required']), self::tags()->rules(['nullable'])]);
    }

    public function beforeSave(FormContext $context): void
    {
        $context->record->user_id = $context->request->user()->id;
        if (self::$before !== null) {
            (self::$before)($context);
        }
    }

    public function afterSave(FormContext $context): void
    {
        if (self::$after !== null) {
            (self::$after)($context);
        }
    }
}
