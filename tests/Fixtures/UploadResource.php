<?php

namespace Laraloop\Tests\Fixtures;

use Closure;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Image;
use Laraloop\Forms\Fields\Number;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Tokenizer;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class UploadResource extends Resource
{
    protected static string $key = 'tests:uploads';

    protected static string $slug = 'files';

    protected static string $model = UploadRecord::class;

    public static ?Form $definition = null;

    public static ?Table $tableDefinition = null;

    public static ?Detail $detailDefinition = null;

    public static ?Closure $before = null;

    public static ?Closure $after = null;

    public function label(): string
    {
        return 'Files';
    }

    public function form(FormContext $context): Form
    {
        return self::$definition ?? Form::make()->schema([
            Text::make('title')->rules(['required']),
            File::make('attachment')->disk('uploads')->acceptedFileTypes(['text/plain'])->maxSize(100)->storeOriginalName('attachment_name')->storeSize('attachment_size')->storeExtension('attachment_extension')->rules(['nullable']),
            Image::make('cover')->disk('uploads')->storeAsJson()->maxSize(10000)->dimensions(maxWidth: 100, maxHeight: 100)->rules(['nullable']),
            Tokenizer::make('tags')->hasCreate()->rules(['nullable']),
            Checkbox::make('is_featured'), Number::make('quantity')->integer()->rules(['nullable']),
        ]);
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

    public function table(): Table
    {
        return self::$tableDefinition ?? Table::make()->columns([TextColumn::make('title')]);
    }

    public function detail(): Detail
    {
        return self::$detailDefinition ?? Detail::make()->schema([TextEntry::make('title')]);
    }
}
