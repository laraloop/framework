<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Laraloop\Resources\Posts\PostResource;
use App\Models\Attachment;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\FileEntry;
use Laraloop\Details\Entries\ImageEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Image;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Tokenizer;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\FileColumn;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class FileAttachmentResource extends Resource
{
    protected static string $key = 'app:resource:file-attachments';

    protected static string $slug = 'file-attachments';

    protected static string $model = Attachment::class;

    protected static ?string $titleAttribute = 'name';

    public function label(): string
    {
        return 'File attachments';
    }

    public function table(): Table
    {
        return Table::make()->rowAction('view')->columns([
            TextColumn::make('name')->label('Name')->sortable(),
            FileColumn::make('document')->label('Document')->disk('post_media')->originalNameAttribute('document_name')->sizeAttribute('document_size'),
            ImageColumn::make('cover')->label('Cover')->disk('post_media')->fromJson()->imageWidth(72),
        ])->defaultSort('name')->standaloneActions([
            CreateAction::make()->primary(), CreateAction::make('create-dialog')->primary(false)->label('Create in dialog')->dialog(),
        ])->rowActions([
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            EditAction::make()->icon('laraloop:edit'),
            EditAction::make('edit-panel')->label('Edit in panel')->panel(),
            EditAction::make('edit-dialog')->label('Edit in dialog')->dialog(),
        ]);
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make()->primary()])->schema([
            TextEntry::make('name')->label('Name'),
            FileEntry::make('document')->label('Document')->disk('post_media')->originalNameAttribute('document_name')->sizeAttribute('document_size'),
            ImageEntry::make('cover')->label('Cover')->disk('post_media')->fromJson()->imageWidth(240),
        ]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
            Tabs::make('attachment')->schema([
                Tab::make('details')->label('Details')->schema([
                    Text::make('name')->label('Name')->rules(['required', 'string', 'max:150']),
                    BelongsTo::make('post')->label('Post')->resource(PostResource::class)->titleAttribute('title')->hasEntriesOnFocus()->rules(['required']),
                    Tokenizer::make('tags')->label('Tags')->hasCreate()->rules(['nullable']),
                ]),
                Tab::make('files')->label('Files')->schema([FormLayout::make()->schema([
                    File::make('document')->label('Document')->description('Plain text or PDF, up to 2 MB. Saved only with the form.')
                        ->disk('post_media')->directory('documents')->acceptedFileTypes(['text/plain', 'application/pdf'])->maxSize(2 * 1024 * 1024)
                        ->storeOriginalName('document_name')->storeSize('document_size')->storeExtension('document_extension')
                        ->rules(['required'])->pruneAtReplace(),
                    Image::make('cover')->label('Cover')->description('JPEG, PNG or WebP, up to 2 MB and 1600 × 1600 pixels.')
                        ->disk('post_media')->directory('covers')->maxSize(2 * 1024 * 1024)->storeAsJson()->mode('dropzone')
                        ->dimensions(maxWidth: 1600, maxHeight: 1600)->rules(['nullable'])->pruneAtRemove()->pruneAtReplace(),
                ])]),
            ]),
        ]);
    }

    public function beforeSave(FormContext $context): void
    {
        if ($context->operation === 'create') {
            $user = $context->request?->user() ?? throw new \LogicException('File creation requires an authenticated request.');
            $context->record?->setAttribute('user_id', $user->getAuthIdentifier());
            $context->record?->setAttribute('media_type', 'upload-demo');
        }
    }
}
