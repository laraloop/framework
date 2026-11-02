<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Models\Attachment;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class AttachmentResource extends Resource
{
    protected static string $key = 'app:resource:attachments';

    protected static string $slug = 'attachments';

    protected static string $model = Attachment::class;

    public function label(): string
    {
        return __('demo.attachments');
    }

    public function table(): Table
    {
        return Table::make()->columns([TextColumn::make('name')->label(__('demo.name'))->sortable(), TextColumn::make('media_type')->label(__('demo.media_type'))])->defaultSort('name');
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([TextEntry::make('name')->label(__('demo.name')), TextEntry::make('media_type')->label(__('demo.media_type'))]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make();
    }
}
