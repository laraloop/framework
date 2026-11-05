<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\DetailExamples;

use App\Laraloop\Resources\Relations\RelatedTablesPostResource;
use Laraloop\Actions\ViewAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;

class DialogPostResource extends RelatedTablesPostResource
{
    protected static string $key = 'app:resource:detail-dialog-posts';

    protected static string $slug = 'detail-dialog-posts';

    public function label(): string
    {
        return __('demo.detail_dialog_posts');
    }

    public function table(): Table
    {
        $table = parent::table();

        return $table->rowActions(array_map(fn ($action) => $action instanceof ViewAction ? $action->dialog() : $action, array_values($table->getRowActions())));
    }

    public function relations(): array
    {
        $relations = parent::relations();
        foreach ($relations as $relation) {
            if ($relation instanceof HasMany && in_array($relation->name, ['comments', 'notes'], true)) {
                $relation->table(fn (Table $table): Table => $table
                    ->rowActions(array_map(fn ($action) => $action instanceof ViewAction ? $action->dialog() : $action, array_values($table->getRowActions())))
                    ->defaultSort($relation->name === 'comments' ? 'body' : 'title')->pagination(10, [10, 25, 50]));
            }
        }

        return $relations;
    }
}
