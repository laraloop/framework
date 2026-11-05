<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\AttachAction;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\DetachAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\HasOne;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\SelectFilter;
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
    public function test_has_one_defaults_and_local_overrides_do_not_mutate_resource_or_actions(): void
    {
        $config = ActionResource::make();
        ActionResource::$detail = [EditAction::make()];
        $definition = HasOne::make('profile')->resource(ActionResource::class);
        $this->assertFalse(method_exists($definition, 'table'));
        $this->assertSame([], $definition->getCreateActions());
        $this->assertSame(['edit'], array_keys($definition->detailDefinition($config)->getActions()));
        $definition->detail(fn ($detail) => $detail->actions([EditAction::make('change')]))
            ->createAction(CreateAction::make('add')->primary()->disabledWhenUnauthorized());
        $this->assertSame(['change'], array_keys($definition->detailDefinition($config)->getActions()));
        $this->assertSame(['edit'], array_keys($config->resource->detail()->getActions()));
        $create = $definition->getCreateActions()['add'];
        $this->assertSame('HasOne.createAction', $create->group());
        $this->assertSame('standalone', $create->target());
        $this->assertTrue($create->isPrimary());
        $this->expectException(InvalidArgumentException::class);
        $definition->createAction(CreateAction::make()->dialog())->getCreateActions();
    }

    public function test_group_overrides_are_independent_and_replacement_tables_have_empty_groups(): void
    {
        $config = ActionResource::make();
        ActionResource::$standalone = [CreateAction::make()];
        ActionResource::$rows = [ViewAction::make(), EditAction::make(), Action::make('custom')->action(fn () => null)];
        ActionResource::$bulk = [Action::make('bulk')->action(fn () => null)];
        $inherited = HasMany::make('comments')->resource($config->resource::class);
        $local = HasMany::make('comments')->resource($config->resource::class)
            ->table(fn (Table $table) => $table->rowActions([ViewAction::make('inspect')]));
        $table = $local->tableDefinition($config);
        $this->assertSame(['inspect'], array_keys($table->getRowActions()));
        $this->assertSame(['create'], array_keys($table->getStandaloneActions()));
        $this->assertSame(['bulk'], array_keys($table->getBulkActions()));
        $this->assertSame(['view', 'edit', 'custom'], array_keys(Action::forRelated($inherited->tableDefinition($config)->getRowActions())));
        $this->assertCount(3, $config->resource->table()->getRowActions());
        $local->table(Table::make()->rowActions([ViewAction::make()]));
        $this->assertSame([], $local->tableDefinition($config)->getStandaloneActions());
        $this->assertSame([], $local->tableDefinition($config)->getBulkActions());
        $this->assertCount(1, $inherited->tableDefinition($config)->getBulkActions());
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

    public function test_many_to_many_configuration_is_copied_and_attach_presets_reject_incompatible_options(): void
    {
        $config = ActionResource::make();
        $table = Table::make()->columns([TextColumn::make('title')]);
        $definition = BelongsToMany::make('tags')->resource(ActionResource::class)->table($table);
        $definition->tableDefinition($config)->columns([]);
        $this->assertCount(1, $definition->tableDefinition($config)->getColumns());
        $this->assertCount(1, $table->getColumns());
        $invalid = [
            fn () => AttachAction::make()->table(Table::make()->rowActions([ViewAction::make()])),
            fn () => AttachAction::make()->table(Table::make()->rowAction('view')),
            fn () => AttachAction::make()->table(Table::make()->filters([SelectFilter::make('state')->options(['a' => 'A'])])),
            fn () => Table::make()->rowActions([AttachAction::make()])->getRowActions(),
            fn () => Table::make()->standaloneActions([DetachAction::make()])->getStandaloneActions(),
            fn () => Table::make()->standaloneActions([AttachAction::make()->action(fn () => null)])->getStandaloneActions(),
            fn () => AttachAction::make()->assertContext(null),
        ];
        foreach ($invalid as $check) {
            try {
                $check();
                $this->fail('Expected incompatible configuration');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
