<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Form;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\DeletionRecord;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class ActionTest extends TestCase
{
    public function test_declarations_validate_as_a_whole_and_keep_explicit_semantics(): void
    {
        $invalid = [
            [Action::make('record-primary')->primary()->action(fn () => null), 'standalone Index'],
            [Action::make('bulk-primary')->bulk()->primary()->action(fn () => null), 'standalone Index'],
            [Action::make('empty'), 'exactly one of action() or url()'],
            [Action::make('both')->url('/')->action(fn () => null), 'exactly one of action() or url()'],
            [Action::make('link')->bulk()->url('/'), 'Navigation cannot use bulk'],
            [Action::make('link')->url('/')->form(Form::make()), 'cannot declare a parameter Form'],
            [Action::make('link')->requiresConfirmation()->url('/'), 'cannot require confirmation'],
            [Action::make('fill')->fillForm([])->action(fn () => null), 'fillForm() requires'],
            [Action::make('standalone')->standalone()->action(fn () => null), 'explicit authorization ability'],
            [Action::make('page')->onPages('detail')->bulk()->action(fn () => null), 'record actions only'],
            [Action::make('page')->standalone()->authorize('create')->onPages('index')->action(fn () => null), 'record actions only'],
            [Action::make('page')->onPages('create')->action(fn () => null), 'accepts index, detail and edit'],
            [Action::make('skip')->skipUnauthorizedRecords()->action(fn () => null), 'requires a bulk action'],
            [Action::make('disabled')->bulk()->disabledWhenUnauthorized()->action(fn () => null), 'requires a record action'],
            [Action::make('icon')->iconButton()->action(fn () => null), 'requires a non-empty icon'],
            [Action::make('target')->bulk()->standalone()->authorize('create')->action(fn () => null), 'cannot be combined'],
            [Action::make('ability')->authorize(' ')->action(fn () => null), 'ability cannot be empty'],
            [CreateAction::make()->bulk(), 'cannot be combined'],
            [EditAction::make()->action(fn () => null), 'destination or target'],
            [ViewAction::make()->url('/'), 'destination or target'],
            [ViewAction::make()->authorize('other'), 'authorization ability'],
        ];
        foreach ($invalid as [$action, $reason]) {
            try {
                $action->validate();
                $this->fail('Accepted invalid '.$action->name);
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($action->name, $exception->getMessage());
                $this->assertStringContainsString($reason, $exception->getMessage());
            }
        }
        $generic = Action::make('create')->action(fn () => null);
        $generic->validate();
        $this->assertSame('record', $generic->target());
        $this->assertSame('runAction', $generic->ability());
        $this->assertSame(['index', 'detail'], $generic->pages());
        $this->assertSame(['index'], ViewAction::make()->pages());
        $this->assertSame(['detail', 'edit'], $generic->onPages('detail', 'edit')->pages());
        $this->assertSame('runDestructiveAction', $generic->destructive()->ability());
        $this->assertNotNull($generic->dialog());
        $this->assertSame('publish', $generic->authorize('publish')->ability());
        $this->assertSame('standalone', CreateAction::make()->target());
        $this->expectException(InvalidArgumentException::class);
        Action::make('bad/name');
    }

    public function test_primary_defaults_alternative_and_ambiguity_are_declaration_level(): void
    {
        $create = CreateAction::make();
        $other = Action::make('import')->standalone()->authorize('create')->action(fn () => null);
        $this->assertTrue($create->isPrimary());
        $this->assertFalse($other->isPrimary());
        ActionResource::$definitions = [$create->primary(false), $other->primary()];
        $this->assertSame(['create', 'import'], array_keys((new ActionResource)->actionDefinitions()));
        $this->assertTrue($other->presentation()['primary']);
        ActionResource::$definitions = [$create->primary(), $other];
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Multiple primary Index actions: create and import');
        (new ActionResource)->actionDefinitions();
    }

    public function test_model_operation_presets_keep_fixed_commands_and_validate_model_compatibility(): void
    {
        $classes = [DeleteAction::class => 'delete', RestoreAction::class => 'restore', ForceDeleteAction::class => 'forceDelete'];
        foreach ($classes as $class => $ability) {
            foreach ([$class::make(), $class::make('selected')->bulk()->skipUnauthorizedRecords()] as $action) {
                $action->validate();
                $action->validateModel(new DeletionRecord);
                $this->assertSame($ability, $action->ability());
                $this->assertFalse($action->usesDefaultAuthorization());
                $this->assertNotNull($action->dialog());
            }
            foreach ([$class::make()->standalone(), $class::make()->authorize('update'), $class::make()->url('/'), $class::make()->action(fn () => null), $class::make()->form(Form::make())] as $invalid) {
                try {
                    $invalid->validate();
                    $this->fail('Accepted incompatible preset');
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('Model operations', $e->getMessage());
                }
            }
            if ($ability !== 'delete') {
                try {
                    $class::make()->validateModel(new Post);
                    $this->fail('Accepted ordinary model');
                } catch (InvalidArgumentException $e) {
                    $this->assertStringContainsString('SoftDeletes', $e->getMessage());
                }
            }
        }
        $this->expectException(InvalidArgumentException::class);
        Action::definitions([DeleteAction::make(), DeleteAction::make()->bulk()]);
    }

    public function test_duplicate_names_are_rejected_and_default_resource_list_is_empty(): void
    {
        ActionResource::$definitions = [ViewAction::make(), Action::make('view')->action(fn () => null)];
        $this->expectException(InvalidArgumentException::class);
        (new ActionResource)->actionDefinitions();
    }
}
