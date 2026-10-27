<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\QueryResource;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\TestCase;

class RelationTest extends TestCase
{
    public function test_action_overrides_share_validation_and_never_mutate_other_definitions(): void
    {
        $config = ActionResource::make();
        ActionResource::$definitions = [
            CreateAction::make(), ViewAction::make(),
            EditAction::make(), Action::make('custom')->action(fn () => null),
        ];
        $inherited = HasMany::make('comments')->resource($config->resource::class);
        $this->assertSame(['create', 'view', 'edit'], array_keys($inherited->actionDefinitions($config)));
        $local = HasMany::make('comments')->resource($config->resource::class)->actions([EditAction::make('change'), ViewAction::make('inspect')]);
        $this->assertSame(['change', 'inspect'], array_keys($local->actionDefinitions($config)));
        $local->actions([]);
        $this->assertSame([], $local->actionDefinitions($config));
        $this->assertSame(['create', 'view', 'edit'], array_keys($inherited->actionDefinitions($config)));
        $this->assertCount(4, $config->resource->actionDefinitions());
        foreach ([
            [Action::make('custom')->action(fn () => null)],
            [ViewAction::make(), EditAction::make('view')],
            [CreateAction::make(), CreateAction::make('second')],
            [ViewAction::make()->authorize('custom')],
        ] as $actions) {
            try {
                $local->actions($actions);
                $this->fail('Expected invalid local actions.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_exact_registration_resolution_and_local_replacement_setters(): void
    {
        $panels = app(PanelRegistry::class);
        $config = $panels->resolveResource('tests:panel', CommentResource::class, 'moderation');
        $this->assertSame($panels->resource('tests:panel', 'tests:comments:moderation'), $config);
        $this->assertInstanceOf(QueryResource::class, $panels->resolveResource('tests:panel', QueryResource::class)->resource);
        $local = HasMany::make('comments')->resource(CommentResource::class)->label('First')->label('Latest')
            ->table(Table::make())->table(fn (Table $table) => $table->columns([TextColumn::make('slug')])->pagination(25, [25]));
        $this->assertSame('Latest', $local->getLabel());
        $this->assertSame('comments', HasMany::make('comments')->getLabel());
        $this->assertSame('slug', $local->tableDefinition($config)->getColumns()[0]->key);
        $this->assertSame('body', $config->resource->table()->getColumns()[0]->key);
        $this->assertSame(10, HasMany::make('comments')->resource(CommentResource::class)->tableDefinition($config)->getDefaultPerPage());
        $replacement = Table::make()->columns([TextColumn::make('tenant')]);
        $local->table($replacement)->tableDefinition($config)->columns([]);
        $this->assertCount(1, $replacement->getColumns());
        $this->assertSame('tenant', $local->tableDefinition($config)->getColumns()[0]->key);
        $local->query(fn ($query) => $query->where('tenant', 999))->query(function ($query) {
            $query->where('approved', true);

            return Comment::query()->where('tenant', 999);
        });
        $builder = Comment::query();
        $local->applyQuery($builder, Request::create('/'));
        $this->assertSame([true], $builder->getBindings());

    }

    public function test_invalid_declarations_and_missing_or_ambiguous_registrations_fail(): void
    {
        $panels = app(PanelRegistry::class);
        $cases = [
            fn () => $panels->resolveResource('tests:panel', PostResource::class),
            fn () => $panels->resolveResource('tests:panel', CommentResource::class),
            fn () => $panels->resolveResource('tests:panel', CommentResource::class, 'absent'),
            fn () => $panels->resolveResource('missing-panel', CommentResource::class),
            fn () => HasMany::make('comments')->resource(\stdClass::class),
            fn () => HasMany::make('comments')->resourceClass(),
        ];
        foreach (['edit', '', 'a-b', 'a/b', '1x', "comments\n"] as $name) {
            $cases[] = fn () => HasMany::make($name);
        }
        foreach ($cases as $case) {
            try {
                $case();
                $this->fail('Expected invalid configuration.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        RelationResource::$definitions = [HasMany::make('comments')->resource(CommentResource::class), HasMany::make('comments')->resource(CommentResource::class)];
        $this->expectExceptionMessage('Duplicate relation name: comments');
        RelationResource::make()->resource->relationDefinitions();
    }
}
