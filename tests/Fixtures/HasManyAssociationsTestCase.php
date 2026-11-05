<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\AssociateAction;
use Laraloop\Actions\DissociateAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use Laraloop\Tests\TestCase;

abstract class HasManyAssociationsTestCase extends TestCase
{
    protected string $relationName = 'comments';

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelatedProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->integer('tenant');
            $table->string('parent_title')->nullable();
            $table->string('body');
            $table->boolean('approved')->default(true);
            $table->string('document')->nullable();
            $table->softDeletes();
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007']);
        $this->record(['title' => 'other']);
        $this->configure();
        RelatedResource::$beforeSaving = RelatedResource::$afterSaving = fn () => throw new \LogicException('Resource hooks must not run.');
    }

    protected function configure(?AssociateAction $associate = null, ?DissociateAction $dissociate = null, bool $soft = false): void
    {
        $this->relationName = $soft ? 'softComments' : 'comments';
        RelatedParentResource::$definitions = [HasMany::make($this->relationName)->resource($soft ? SoftRelatedResource::class : RelatedResource::class)
            ->query(function ($q) use ($soft): void {
                $q->where('body', '!=', 'filtered');
                if ($soft) {
                    $q->withTrashed();
                }
            })
            ->table($this->picker()->standaloneActions([$associate ?? AssociateAction::make()->table($this->picker())->query(fn ($q) => $q->where('body', '!=', 'blocked')->withoutGlobalScope('hidden')->with('post')->withCount('post'))])
                ->rowActions([DissociateAction::make()->disabledWhenUnauthorized()])->bulkActions([$dissociate ?? DissociateAction::make()]))];
    }

    protected function picker(): Table
    {
        return Table::make()->columns([TextColumn::make('body')->sortable()])->searchable(['body'])->defaultSort('body')->pagination(10, [10, 25]);
    }

    protected function child(string $name, array $data = []): LookupComment
    {
        return LookupComment::create(['slug' => 'route-'.$name, 'body' => $name, 'parent_title' => null, ...$data]);
    }

    protected function url(string $suffix = ''): string
    {
        return '/related/parents/0007/'.$this->relationName.$suffix;
    }

    protected function invocation(array $target = ['kind' => 'standalone'], array $query = []): array
    {
        return ['target' => $target, 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1, ...$query]]];
    }

    protected function candidates(array $picker = [])
    {
        return $this->getJson($this->url('/_actions/associate/candidates').'?'.http_build_query([...$this->invocation(), 'picker' => $picker]));
    }

    protected function associate(mixed $keys)
    {
        return $this->post($this->url('/_actions/associate'), [...$this->invocation(), 'data' => ['recordKeys' => $keys]]);
    }

    protected function dissociate(array $target, array $query = [])
    {
        return $this->post($this->url('/_actions/dissociate'), $this->invocation($target, $query));
    }
}
