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
use Laraloop\Tests\Fixtures\DeletionRecord;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class ActionTest extends TestCase
{
    public function test_group_validation_keeps_existing_guards_and_reports_local_identity(): void
    {
        $invalid = [
            [Action::make('primary')->primary()->action(fn () => null), 'Table.rowActions', 'header groups'],
            [Action::make('primary')->primary()->action(fn () => null), 'Table.bulkActions', 'header groups'],
            [Action::make('empty'), 'Detail.actions', 'exactly one of action() or url()'],
            [Action::make('both')->url('/')->action(fn () => null), 'Detail.actions', 'exactly one'],
            [Action::make('link')->url('/'), 'Table.bulkActions', 'Navigation cannot use bulk'],
            [Action::make('link')->url('/')->form(Form::make()), 'Detail.actions', 'parameter Form'],
            [Action::make('link')->requiresConfirmation()->url('/'), 'Detail.actions', 'confirmation'],
            [Action::make('fill')->fillForm([])->action(fn () => null), 'Detail.actions', 'fillForm() requires'],
            [Action::make('standalone')->action(fn () => null), 'Table.standaloneActions', 'explicit authorization ability'],
            [Action::make('skip')->skipUnauthorizedRecords()->action(fn () => null), 'Detail.actions', 'requires a bulk action'],
            [Action::make('disabled')->disabledWhenUnauthorized()->action(fn () => null), 'Table.bulkActions', 'requires a record action'],
            [Action::make('icon')->iconButton()->action(fn () => null), 'Detail.actions', 'non-empty icon'],
            [Action::make('ability')->authorize(' ')->action(fn () => null), 'Detail.actions', 'ability cannot be empty'],
            [CreateAction::make(), 'Detail.actions', 'destination or target'],
            [ViewAction::make(), 'Table.standaloneActions', 'destination or target'],
            [EditAction::make()->action(fn () => null), 'Detail.actions', 'destination or target'],
            [ViewAction::make()->url('/'), 'Detail.actions', 'destination or target'],
            [ViewAction::make()->authorize('other'), 'Detail.actions', 'authorization ability'],
        ];
        foreach ($invalid as [$action, $group, $reason]) {
            try {
                Action::definitions([$action], $group);
                $this->fail('Accepted invalid '.$action->name);
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($action->name, $exception->getMessage());
                $this->assertStringContainsString($group, $exception->getMessage());
                $this->assertStringContainsString($reason, $exception->getMessage());
            }
        }
        $generic = Action::make('create')->action(fn () => null);
        $this->assertSame('runAction', $generic->ability());
        $this->assertSame('runDestructiveAction', $generic->destructive()->ability());
        $this->assertNotNull($generic->dialog());
        $this->assertSame('publish', $generic->authorize('publish')->ability());
        $this->expectException(InvalidArgumentException::class);
        Action::make('bad/name');
    }

    public function test_primary_defaults_alternative_and_duplicates_are_declaration_level(): void
    {
        $create = CreateAction::make();
        $other = Action::make('import')->authorize('create')->action(fn () => null)->primary();
        $this->assertTrue($create->isPrimary());
        $actions = Action::definitions([$create->primary(false), $other], 'Table.standaloneActions');
        $this->assertSame(['create', 'import'], array_keys($actions));
        foreach ([[$create->primary(), $other], [$other, clone $other]] as $definitions) {
            try {
                Action::definitions($definitions, 'Table.standaloneActions');
                $this->fail('Accepted ambiguous group');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('Table.standaloneActions', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate action name: view');
        Action::definitions([ViewAction::make(), Action::make('view')->action(fn () => null)], 'Detail.actions');
    }

    public function test_model_operations_validate_on_each_surface_and_keep_fixed_behavior(): void
    {
        foreach ([DeleteAction::class => 'delete', RestoreAction::class => 'restore', ForceDeleteAction::class => 'forceDelete'] as $class => $ability) {
            foreach (['Table.rowActions', 'Table.bulkActions', 'Detail.actions', 'Form.actions'] as $group) {
                $action = array_values(Action::definitions([$class::make()], $group, new DeletionRecord))[0];
                $this->assertSame($ability, $action->ability());
                $this->assertFalse($action->usesDefaultAuthorization());
                $this->assertNotNull($action->dialog());
            }
            foreach ([$class::make()->authorize('update'), $class::make()->url('/'), $class::make()->action(fn () => null), $class::make()->form(Form::make())] as $invalid) {
                try {
                    Action::definitions([$invalid], 'Detail.actions');
                    $this->fail('Accepted incompatible preset');
                } catch (InvalidArgumentException $exception) {
                    $this->assertStringContainsString('Model operations', $exception->getMessage());
                }
            }
            try {
                Action::definitions([$class::make()], 'Table.standaloneActions');
                $this->fail('Accepted standalone model operation');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('standalone', $exception->getMessage());
            }
            if ($ability !== 'delete') {
                try {
                    Action::definitions([$class::make()], 'Detail.actions', new Post);
                    $this->fail('Accepted ordinary model');
                } catch (InvalidArgumentException $exception) {
                    $this->assertStringContainsString('SoftDeletes', $exception->getMessage());
                }
            }
        }
    }
}
