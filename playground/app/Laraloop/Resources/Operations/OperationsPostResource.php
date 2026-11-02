<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Operations;

use App\Laraloop\Resources\Posts\PostResource;
use App\Models\Post;
use App\Services\RecalculatePostMetrics;
use Illuminate\Database\Eloquent\Collection;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Tables\Columns\NumberColumn;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

class OperationsPostResource extends PostResource
{
    protected static string $key = 'app:resource:operation-posts';

    public function table(): Table
    {
        $recalculate = fn (Post $post) => app(RecalculatePostMetrics::class)->run($post);

        return parent::table()->standaloneActions([CreateAction::make()])->columns([
            TextColumn::make('title')->sortable(), NumberColumn::make('word_count')->label('Word count'),
            TextColumn::make('description'),
        ])->rowActions([
            ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make()->icon('laraloop:edit'),
            Action::make('recalculate')->label('Recalculate word count')->authorize('update')->queue('database', 'laraloop-operations-demo')->action($recalculate)->successMessage('Word count recalculated'),
            Action::make('recalculate-sync')->label('Recalculate now')->authorize('update')->action($recalculate)->successMessage('Word count recalculated synchronously'),
            ...$this->testActions(),
        ])->bulkActions([
            Action::make('recalculate-many')->label('Recalculate selected')->authorize('update')->queue('database', 'laraloop-operations-demo')->requiresConfirmation()
                ->action($this->recalculateMany(...))
                ->successMessage('Selected word counts recalculated'),
        ]);
    }

    /** @param Collection<int, Post> $posts */
    private function recalculateMany(Collection $posts): void
    {
        foreach ($posts as $post) {
            app(RecalculatePostMetrics::class)->run($post);
        }
    }

    /** @return list<Action> */
    private function testActions(): array
    {
        // Controlled failure belongs only to the explicitly isolated browser fixture.
        if (! app()->environment('browser-testing')) {
            return [];
        }

        return [Action::make('fail')->label('Test queued failure')->authorize('update')->queue('database', 'laraloop-operations-demo')
            ->action(function (): void {
                throw new \RuntimeException('Private fixture failure details');
            })];
    }
}
