<?php

namespace Laraloop\Tests\Unit;

use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Form;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\TestCase;

class ActionTest extends TestCase
{
    public function test_declarations_validate_as_a_whole_and_keep_explicit_semantics(): void
    {
        $invalid = [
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

    public function test_duplicate_names_are_rejected_and_default_resource_list_is_empty(): void
    {
        ActionResource::$definitions = [ViewAction::make(), Action::make('view')->action(fn () => null)];
        $this->expectException(InvalidArgumentException::class);
        (new ActionResource)->actionDefinitions();
    }
}
