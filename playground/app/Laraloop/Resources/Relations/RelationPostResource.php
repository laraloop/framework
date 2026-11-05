<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Laraloop\Resources\Notes\NoteResource;
use App\Laraloop\Resources\Posts\PostResource;
use Laraloop\Actions\AssociateAction;
use Laraloop\Actions\AttachAction;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\DetachAction;
use Laraloop\Actions\DissociateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BelongsToEntry;
use Laraloop\Details\Entries\BelongsToManyEntry;
use Laraloop\Details\Entries\FileEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\BelongsToMany;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\BelongsToColumn;
use Laraloop\Tables\Columns\BelongsToManyColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class RelationPostResource extends PostResource
{
    protected static string $key = 'app:resource:relation-posts';

    protected static string $slug = 'relation-posts';

    protected static ?string $titleAttribute = 'title';

    public function label(): string
    {
        return 'Relation posts';
    }

    public function table(): Table
    {
        return Table::make()->columns([
            TextColumn::make('title')->label('Title')->sortable(),
            BelongsToColumn::make('author')->label('Author')->resource(UserResource::class),
            BelongsToManyColumn::make('tags')->label('Tags')->resource(TagResource::class)->overflow(maxVisibleItems: 2)->width(320),
        ])->standaloneActions([CreateAction::make()->icon('laraloop:create'), CreateAction::make('create-dialog')->primary(false)->label('Create in dialog')->dialog(), CreateAction::make('create-panel')->primary(false)->label('Create in panel')->panel()])
            ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit'), EditAction::make('edit-dialog')->label('Edit in dialog')->placement('menu')->dialog(), EditAction::make('edit-panel')->label('Edit in panel')->placement('menu')->panel()])
            ->rowAction('edit-panel')->searchable(['title'])->defaultSort('title');
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([Tabs::make('post')->schema([
            Tab::make('content')->label('Content')->schema([
                Text::make('title')->label('Title')->rules(['required', 'max:200']),
                BelongsTo::make('author')->label('Author')->resource(UserResource::class)->titleAttribute('name')->hasEntriesOnFocus()->rules(['nullable']),
            ]),
            Tab::make('relations')->label('Tags and file')->schema([
                BelongsToMany::make('tags')->label('Tags')->resource(TagResource::class)->titleAttribute('name')->descriptionAttribute('description')->hasEntriesOnFocus()
                    ->query(fn ($query) => $query->where('active', true))->rules(['nullable', 'max:12']),
                File::make('document')->label('Document')->disk('post_media')->directory('relations')->acceptedFileTypes(['text/plain', 'application/pdf'])->maxSize(2 * 1024 * 1024)->rules(['nullable']),
            ]),
        ])]);
    }

    public function relations(): array
    {
        return [\Laraloop\Relations\BelongsToMany::make('tags')->label('Tags')->resource(TagResource::class)
            ->table(fn (Table $table) => $table->searchable(['name'])->pagination(10, [10, 25])
                ->standaloneActions([AttachAction::make()->primary()->table(Table::make()->columns([
                    TextColumn::make('name')->label('Name')->sortable(),
                    TextColumn::make('description')->label('Description'),
                ])->searchable(['name'])->defaultSort('name')->pagination(10, [10, 25]))
                    ->query(fn ($query) => $query->where('active', true))])
                ->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), DetachAction::make()])
                ->bulkActions([DetachAction::make()->skipUnauthorizedRecords()])),
            HasMany::make('comments')->label(__('demo.comments'))->resource(CommentResource::class, 'moderation')
                ->table(fn (Table $table) => $table->standaloneActions([
                    AssociateAction::make()->primary()->table(Table::make()->columns([
                        TextColumn::make('body')->label(__('demo.comment'))->sortable(),
                    ])->searchable(['body'])->defaultSort('body')->pagination(10, [10, 25])),
                ])),
            HasMany::make('notes')->label(__('demo.notes'))->resource(NoteResource::class)
                ->table(fn (Table $table) => $table->standaloneActions([
                    AssociateAction::make()->primary()->table(Table::make()->columns([
                        TextColumn::make('title')->label(__('demo.title'))->sortable(),
                    ])->searchable(['title'])->defaultSort('title')->pagination(10, [10, 25])),
                    AssociateAction::make('associate-free')->label(__('demo.associate_free_notes'))
                        ->placement('inline')->query(fn ($query) => $query->whereNull('post_id'))
                        ->table(Table::make()->columns([TextColumn::make('title')->label(__('demo.title'))->sortable()])
                            ->searchable(['title'])->defaultSort('title')->pagination(10, [10, 25])),
                ])->rowActions([ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit'), DissociateAction::make()])
                    ->bulkActions([DissociateAction::make()->skipUnauthorizedRecords()]))];
    }

    public function detail(): Detail
    {
        return Detail::make()->actions([EditAction::make()])->schema([
            TextEntry::make('title')->label('Title'),
            BelongsToEntry::make('author')->label('Author')->resource(UserResource::class),
            BelongsToManyEntry::make('tags')->label('Tags')->resource(TagResource::class)->overflow(maxVisibleItems: 3),
            FileEntry::make('document')->label('Document')->disk('post_media'),
        ]);
    }
}
