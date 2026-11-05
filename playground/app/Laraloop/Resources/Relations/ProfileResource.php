<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Models\Profile;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\BelongsToEntry;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\BelongsToColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class ProfileResource extends Resource
{
    protected static string $key = 'app:resource:profiles';

    protected static string $slug = 'profiles';

    protected static string $model = Profile::class;

    protected static ?string $titleAttribute = 'job_title';

    public function label(): string
    {
        return 'Profiles';
    }

    public function table(): Table
    {
        return Table::make()->columns([
            TextColumn::make('job_title')->label('Job title')->sortable(),
            BelongsToColumn::make('user')->label('Author')->resource(UserResource::class),
        ])->standaloneActions([CreateAction::make()->primary()])
            ->rowActions([ViewAction::make(), EditAction::make()])->defaultSort('job_title');
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([
            BelongsToEntry::make('user')->label('Author')->resource(UserResource::class),
            TextEntry::make('job_title')->label('Job title'),
            TextEntry::make('bio')->label('Biography'),
        ])->actions([EditAction::make()->primary()]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make()->schema([
            BelongsTo::make('user')->label('Author')->resource(UserResource::class)
                ->titleAttribute('name')->hasEntriesOnFocus()->rules(['required']),
            Text::make('job_title')->label('Job title')->rules(['required', 'string', 'max:255']),
            Textarea::make('bio')->label('Biography')->rules(['nullable', 'string', 'max:2000']),
        ]);
    }
}
