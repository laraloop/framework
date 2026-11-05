<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Models\User;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\TextEntry;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\HasOne;
use Laraloop\Resources\Resource;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class UserResource extends Resource
{
    protected static string $key = 'app:resource:relation-users';

    protected static string $slug = 'relation-users';

    protected static string $model = User::class;

    protected static ?string $titleAttribute = 'name';

    public function label(): string
    {
        return 'Authors';
    }

    public function table(): Table
    {
        return Table::make()->columns([TextColumn::make('name')->sortable()])->rowActions([ViewAction::make()])->defaultSort('name');
    }

    public function detail(): Detail
    {
        return Detail::make()->schema([TextEntry::make('name')]);
    }

    public function form(FormContext $context): Form
    {
        return Form::make();
    }

    public function relations(): array
    {
        return [HasOne::make('profile')->label('Profile')->resource(ProfileResource::class)->createAction(CreateAction::make()->primary()),
            HasMany::make('authoredPosts')->label('Posts')->resource(RelationPostResource::class)];
    }
}
