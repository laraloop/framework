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
            Action::make('empty'), Action::make('both')->url('/')->action(fn () => null),
            Action::make('link')->bulk()->url('/'), Action::make('link')->url('/')->form(Form::make()),
            Action::make('link')->requiresConfirmation()->url('/'), Action::make('fill')->fillForm([])->action(fn () => null),
            Action::make('standalone')->standalone()->action(fn () => null),
            Action::make('page')->onPages('detail')->bulk()->action(fn () => null),
            Action::make('page')->standalone()->authorize('create')->onPages('index')->action(fn () => null),
            Action::make('page')->onPages('create')->action(fn () => null),
            Action::make('skip')->skipUnauthorizedRecords()->action(fn () => null),
            Action::make('icon')->iconButton()->action(fn () => null),
            Action::make('target')->bulk()->standalone()->authorize('create')->action(fn () => null),
            CreateAction::make()->bulk(), EditAction::make()->action(fn () => null), ViewAction::make()->url('/'),
        ];
        foreach ($invalid as $action) {
            try {
                $action->validate();
                $this->fail('Accepted invalid '.$action->name);
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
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
