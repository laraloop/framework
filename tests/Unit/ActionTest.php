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
    public function test_shared_declaration_remains_independent_between_groups_and_resolved_clones(): void
    {
        $source = Action::make('run')->authorize('update')->action(fn () => null);
        $row = Action::definitions([$source], 'Table.rowActions')['run'];
        $bulk = Action::definitions([$source], 'Table.bulkActions')['run'];
        $header = Action::definitions([$source], 'Detail.actions')['run'];
        $header->primary()->label('Changed');
        $this->assertSame('unresolved', $source->group());
        $this->assertSame('record', $row->target());
        $this->assertSame('bulk', $bulk->target());
        $this->assertFalse($source->isPrimary());
        $this->assertFalse($row->isPrimary());
        $this->assertFalse($bulk->isPrimary());
        $this->assertSame('run', $row->labelText());
        $this->assertSame('run', $bulk->labelText());
    }

    public function test_placement_defaults_and_overrides_use_capabilities_and_do_not_mutate_declarations(): void
    {
        foreach (['Table.standaloneActions', 'Table.rowActions', 'Table.bulkActions', 'Detail.actions', 'Form.actions'] as $group) {
            $action = Action::make('view')->authorize('update')->action(fn () => null);
            $resolved = Action::definitions([$action], $group)['view'];
            $this->assertSame(['desktop' => $group === 'Table.bulkActions' ? 'inline' : 'menu', 'mobile' => 'menu'], $resolved->presentation()['placement']);
            foreach ([['inline', null], ['menu', null], ['menu', 'inline'], ['inline', 'menu']] as [$desktop, $mobile]) {
                $action->placement($desktop, $mobile);
                $this->assertSame(['desktop' => $desktop, 'mobile' => $mobile ?? $desktop], Action::definitions([$action], $group)['view']->presentation()['placement']);
            }
            $this->assertSame($group === 'Table.bulkActions' ? 'inline' : 'menu', $resolved->presentation()['placement']['desktop']);
        }
        foreach ([ViewAction::make('inspect'), EditAction::make('modify')] as $action) {
            $this->assertSame(['desktop' => 'inline', 'mobile' => 'menu'], Action::definitions([$action], 'Table.rowActions')[$action->name]->presentation()['placement']);
        }
        foreach (['Table.standaloneActions', 'Detail.actions', 'Form.actions'] as $group) {
            $action = Action::make('run')->authorize('update')->action(fn () => null)->primary();
            $this->assertSame(['desktop' => 'inline', 'mobile' => 'inline'], Action::definitions([$action], $group)['run']->presentation()['placement']);
        }
    }

    public function test_placement_final_validation_is_independent_of_setter_order(): void
    {
        foreach ([['invalid', null], ['inline', 'invalid'], ['menu', null], ['inline', 'menu'], ['menu', 'inline']] as [$desktop, $mobile]) {
            foreach ([true, false] as $primaryFirst) {
                $action = Action::make('run')->authorize('update')->action(fn () => null);
                $primaryFirst ? $action->primary()->placement($desktop, $mobile) : $action->placement($desktop, $mobile)->primary();
                try {
                    Action::definitions([$action], 'Detail.actions');
                    $this->fail('Invalid placement accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('Detail.actions: run', $error->getMessage());
                }
            }
        }
        $action = Action::make('run')->action(fn () => null)->placement('invalid')->placement('menu', 'inline')->placement('inline');
        $this->assertSame(['desktop' => 'inline', 'mobile' => 'inline'], Action::definitions([$action], 'Detail.actions')['run']->presentation()['placement']);
    }

    public function test_resource_presentation_is_single_last_call_wins_and_groups_are_validated(): void
    {
        $view = ViewAction::make();
        foreach ([['dialog', true, 'dialog'], ['panel', true, 'panel'], ['dialog', false, 'page'], ['panel', true, 'panel'], ['panel', false, 'page']] as [$method, $enabled, $expected]) {
            $this->assertSame($expected, $view->{$method}($enabled)->resourcePresentation());
        }
        foreach ([[CreateAction::make(), 'Table.standaloneActions'], [ViewAction::make(), 'Table.rowActions'], [EditAction::make(), 'Table.rowActions']] as [$action, $group]) {
            $this->assertSame('panel', array_values(Action::definitions([$action->panel()], $group))[0]->resourcePresentation());
        }
        foreach ([[ViewAction::make(), 'Detail.actions'], [EditAction::make(), 'Form.actions'], [CreateAction::make(), 'Table.bulkActions'], [Action::make('view')->url('/'), 'Table.rowActions'], [Action::make('edit')->action(fn () => null), 'Table.rowActions']] as [$action, $group]) {
            try {
                Action::definitions([$action->panel()], $group);
                $this->fail('Invalid panel action accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString($group, $error->getMessage());
            }
        }
    }

    public function test_dynamic_values_are_record_local_and_not_evaluated_during_normalization(): void
    {
        $calls = 0;
        $declaration = Action::make('toggle')->label(function (Post $record) use (&$calls) {
            $calls++;
            $this->assertTrue($record->exists);

            return $record->is_featured ? 'Unfeature' : 'Feature';
        })->icon(fn (Post $record) => $record->is_featured ? 'remove' : 'add')
            ->authorize(fn (Post $record) => $record->is_featured ? 'unfeature' : 'feature')->iconButton()->requiresConfirmation()->action(fn () => null);
        $action = Action::definitions([$declaration], 'Table.rowActions', new Post)['toggle'];
        $this->assertSame(0, $calls);
        $first = $this->record();
        $second = $this->record(['is_featured' => true]);
        foreach ([[$first, 'Feature', 'add', 'feature'], [$second, 'Unfeature', 'remove', 'unfeature'], [$first, 'Feature', 'add', 'feature']] as [$record, $label, $icon, $ability]) {
            $this->assertSame($label, $action->presentation($record)['label']);
            $this->assertSame($icon, $action->iconName($record));
            $this->assertSame($ability, $action->ability($record));
            $this->assertSame($label, $action->dialogData($record)['confirmLabel']);
        }
        $this->assertFalse($action->usesDefaultAuthorization());
        $this->assertSame('Override', $action->dialogTitle('Override')->dialogData($first)['title']);
    }

    public function test_dynamic_combinations_and_resolved_types_are_validated(): void
    {
        foreach (['Table.bulkActions', 'Table.standaloneActions'] as $group) {
            foreach (['label', 'icon', 'authorize'] as $property) {
                try {
                    Action::definitions([Action::make('run')->authorize('update')->{$property}(fn () => $this->fail('Called without record'))->action(fn () => null)], $group);
                    $this->fail('Accepted dynamic property without record');
                } catch (InvalidArgumentException $exception) {
                    $this->assertStringContainsString($group, $exception->getMessage());
                }
            }
        }
        foreach ([ViewAction::make()->applicableWhen(fn () => true), Action::make('url')->url('/')->applicableWhen(fn () => true), ViewAction::make()->authorize(fn () => 'view'), DeleteAction::make()->authorize(fn () => 'delete')] as $invalid) {
            try {
                Action::definitions([$invalid], 'Table.rowActions');
                $this->fail('Accepted incompatible dynamic preset or link');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('Table.rowActions', $exception->getMessage());
            }
        }
        $record = $this->record();
        foreach ([['label', 'labelText', false], ['icon', 'iconName', []], ['authorize', 'ability', true], ['authorize', 'ability', ' '], ['applicableWhen', 'appliesTo', 1]] as [$setter, $getter, $value]) {
            $action = Action::definitions([Action::make('invalid')->{$setter}(fn () => $value)->action(fn () => null)], 'Detail.actions')['invalid'];
            try {
                $action->{$getter}($record);
                $this->fail('Accepted invalid resolved type');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('Detail.actions: invalid', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        Action::make('empty-icon')->icon(fn () => '')->iconButton()->presentation($record);
    }

    public function test_applicability_can_only_restrict_native_preset_states(): void
    {
        $record = new DeletionRecord;
        foreach ([DeleteAction::make(), RestoreAction::make(), ForceDeleteAction::make()] as $declaration) {
            $action = Action::definitions([$declaration->applicableWhen(fn () => true)], 'Table.rowActions', $record)[$declaration->name];
            $this->assertSame($declaration instanceof DeleteAction, $action->appliesTo($record));
            $record->removed_at = now();
            $this->assertSame(! ($declaration instanceof DeleteAction), $action->appliesTo($record));
            $this->assertFalse($action->applicableWhen(fn () => false)->appliesTo($record));
            $record->removed_at = null;
        }
        $this->expectException(InvalidArgumentException::class);
        Action::definitions([Action::make('standalone')->authorize('create')->applicableWhen(fn () => true)->action(fn () => null)], 'Table.standaloneActions');
    }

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
        $this->assertNotNull($generic->dialogData());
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
                $this->assertNotNull($action->dialogData());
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
