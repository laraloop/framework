<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Notifications\Notification;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ResourceActionsTest extends TestCase
{
    private function invocation(Post $record, string $page = 'index'): array
    {
        return ['target' => ['kind' => 'record', 'recordKey' => (string) $record->getRouteKey()], 'origin' => $page === 'index' ? ['page' => 'index', 'query' => ['filters' => '[]', 'sort' => 'title', 'page' => 2, 'per_page' => 10]] : ['page' => $page]];
    }

    private function prepare(string $action, array $invocation)
    {
        return $this->getJson('/admin/actions/_actions/'.$action.'/form?'.http_build_query($invocation));
    }

    public function test_placement_is_serialized_as_presentation_for_each_local_group(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        $command = fn (string $key) => Action::make($key)->authorize('update')->action(fn () => null);
        ActionResource::$standalone = [CreateAction::make(), Action::make('host')->authorize('viewAny')->url('/host')->placement('inline', 'menu')];
        ActionResource::$rows = [ViewAction::make('inspect'), EditAction::make()->panel()->placement('menu', 'inline'), $command('view')];
        ActionResource::$bulk = [$command('bulk')];
        ActionResource::$detail = [EditAction::make()->primary(), $command('detail')];
        ActionResource::$edit = [ViewAction::make()->placement('inline')];
        $index = $this->page('/admin/actions')->assertOk();
        foreach ([
            'actions.header.0' => ['inline', 'inline'],
            'actions.header.1' => ['inline', 'menu'],
            'actions.bulk.0' => ['inline', 'menu'],
            'table.rows.0.actions.0' => ['inline', 'menu'],
            'table.rows.0.actions.1' => ['menu', 'inline'],
            'table.rows.0.actions.2' => ['menu', 'menu'],
        ] as $path => [$desktop, $mobile]) {
            $index->assertJsonPath("props.$path.placement", compact('desktop', 'mobile'))
                ->assertJsonMissingPath("props.$path.behavior.placement");
        }
        $this->page('/admin/actions/'.$record->id)->assertOk()
            ->assertJsonPath('props.actions.header.0.placement', ['desktop' => 'inline', 'mobile' => 'inline'])
            ->assertJsonPath('props.actions.header.1.placement', ['desktop' => 'menu', 'mobile' => 'menu']);
        $this->page('/admin/actions/'.$record->id.'/edit')->assertOk()
            ->assertJsonPath('props.actions.header.0.placement', ['desktop' => 'inline', 'mobile' => 'inline']);
    }

    public function test_same_name_resolves_each_group_and_missing_groups_never_fall_back(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        $calls = [];
        foreach (['standalone', 'rows', 'bulk', 'detail', 'edit'] as $group) {
            ActionResource::${$group} = [Action::make('shared')->authorize($group === 'standalone' ? 'create' : 'update')
                ->form(Form::make()->schema([Text::make('source')->rules(['required'])]))
                ->fillForm(['source' => $group])->action(function (...$arguments) use (&$calls, $group, $record) {
                    if ($group === 'bulk') {
                        $this->assertInstanceOf(Collection::class, $arguments[0]);
                        $this->assertSame([$record->id], $arguments[0]->modelKeys());
                    } elseif ($group !== 'standalone') {
                        $this->assertSame($record->id, $arguments[0]->id);
                    }
                    $calls[] = $group;
                })];
        }
        $inputs = [
            'rows' => $this->invocation($record),
            'detail' => $this->invocation($record, 'detail'),
            'edit' => $this->invocation($record, 'edit'),
            'standalone' => [...$this->invocation($record), 'target' => ['kind' => 'standalone']],
            'bulk' => [...$this->invocation($record), 'target' => ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => [(string) $record->id]]]],
        ];
        foreach ($inputs as $group => $input) {
            $this->prepare('shared', $input)->assertOk()->assertJsonPath('form.values.source', $group);
            $this->post('/admin/actions/_actions/shared', [...$input, 'data' => ['source' => 'submitted']])->assertRedirect()->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
            $this->assertSame($group, end($calls));
            ActionResource::${$group} = [];
            $this->prepare('shared', $input)->assertNotFound();
            $this->post('/admin/actions/_actions/shared', $input)->assertNotFound();
        }
        $this->assertCount(5, $calls);
        foreach (['detail', 'edit'] as $page) {
            foreach (['standalone', 'bulk'] as $target) {
                $input = [...$inputs[$target], 'origin' => ['page' => $page]];
                $this->prepare('missing', $input)->assertUnprocessable();
                $this->post('/admin/actions/_actions/missing', $input)->assertBadRequest();
            }
        }
        ActionResource::$rows = [ViewAction::make('shared')];
        $this->prepare('shared', $inputs['rows'])->assertNotFound();
        $this->post('/admin/actions/_actions/shared', $inputs['rows'])->assertNotFound();
    }

    public function test_edit_form_receives_authorized_persisted_context_and_rechecks_its_group(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        $built = 0;
        $calls = 0;
        ActionResource::$editFactory = function ($context) use ($record, &$built, &$calls) {
            $built++;
            $this->assertSame('edit', $context->operation);
            $this->assertSame($record->id, $context->record->id);
            $this->assertTrue($context->record->exists);
            $this->assertSame('First post', $context->record->title);
            $this->assertNotNull($context->request);
            $this->assertSame('tests:panel', $context->panel->key());
            $this->assertSame('tests:actions:default', $context->resource->key());

            return Form::make()->actions($context->record->status === 'draft' ? [Action::make('draft-only')->form(Form::make())->action(function () use (&$calls) {
                $calls++;
            })] : []);
        };
        $input = $this->invocation($record, 'edit');
        $this->prepare('draft-only', $input)->assertOk();
        $this->post('/admin/actions/_actions/draft-only', [...$input, 'data' => ['title' => 'Unsaved title']])->assertRedirect();
        $this->assertSame(2, $built);
        $this->assertSame(1, $calls);
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->prepare('draft-only', $input)->assertForbidden();
        $this->post('/admin/actions/_actions/draft-only', $input)->assertForbidden();
        $this->assertSame(2, $built);
        $this->actingAs($this->user());
        $foreign = $this->record(['user_id' => 99]);
        $this->prepare('draft-only', $this->invocation($foreign, 'edit'))->assertNotFound();
        $this->assertSame(2, $built);
        $record->update(['status' => 'published']);
        $this->prepare('draft-only', $input)->assertNotFound();
        $this->post('/admin/actions/_actions/draft-only', $input)->assertNotFound();
        $this->assertSame(1, $calls);
    }

    public function test_nested_parameter_actions_fail_on_direct_prepare_and_submit(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        ActionResource::$rows = [Action::make('parameters')->form(Form::make()->actions([Action::make('nested')->action(fn () => null)]))->action(fn () => $this->fail('Invalid parameters executed'))];
        $this->withoutExceptionHandling();
        foreach (['GET', 'POST'] as $method) {
            try {
                $method === 'GET' ? $this->prepare('parameters', $this->invocation($record)) : $this->post('/admin/actions/_actions/parameters', $this->invocation($record));
                $this->fail('Accepted nested actions');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('Form.actions [nested]', $exception->getMessage());
            }
        }
    }

    public function test_metadata_replaces_crud_links_and_resolves_current_registration_without_initializing_form_values(): void
    {
        $this->actingAs($this->user());
        $record = $this->record(['status' => 'published']);
        ActionResource::$standalone = [
            CreateAction::make(),
        ];
        ActionResource::$rows = [
            ViewAction::make()->icon('laraloop:view')->iconButton(),
            EditAction::make(),
            Action::make('inspect')->authorize('view')->url(fn ($record) => '/host/'.$record->id),
            Action::make('params')->form(fn () => Form::make())->fillForm(fn () => throw new \LogicException('Eager values'))->action(fn () => null),
        ];
        ActionResource::$edit = [
            Action::make('params')->form(fn () => Form::make())->fillForm(fn () => throw new \LogicException('Eager values'))->action(fn () => null),
        ];
        ActionResource::$detail = [EditAction::make(), Action::make('inspect')->authorize('view')->url(fn ($record) => '/host/'.$record->id)];
        $response = $this->page('/admin/action-published')->assertOk()->assertJsonMissingPath('props.links.create')->assertJsonMissingPath('props.table.rows.0.links')->assertJsonCount(1, 'props.actions.header')->assertJsonCount(4, 'props.table.rows.0.actions');
        $response->assertJsonPath('props.actions.header.0.primary', true)->assertJsonPath('props.table.rows.0.actions.0.primary', false)->assertJsonPath('props.actions.header.0.behavior.url', '/admin/action-published/create')->assertJsonPath('props.table.rows.0.actions.0.behavior.url', '/admin/action-published/'.$record->id)->assertJsonPath('props.table.rows.0.actions.2.behavior.visit', 'document');
        $this->page('/admin/actions/'.$record->id.'/edit')->assertJsonCount(1, 'props.actions.header');
        $this->page('/admin/actions/'.$record->id)->assertJsonCount(2, 'props.actions.header');
        $this->page('/admin/actions/create')->assertJsonCount(0, 'props.actions.header');
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->page('/admin/actions')->assertJsonCount(0, 'props.actions.header')->assertJsonCount(2, 'props.table.rows.0.actions');
    }

    public function test_hidden_primary_never_promotes_a_secondary_or_hides_ambiguous_configuration(): void
    {
        $this->actingAs($this->user(['manage_posts' => false]));
        ActionResource::$standalone = [
            CreateAction::make(),
            Action::make('open')->authorize('viewAny')->url('/host'),
        ];
        $this->page('/admin/actions')->assertJsonCount(1, 'props.actions.header')->assertJsonPath('props.actions.header.0.primary', false);
        ActionResource::$standalone[1]->primary();
        $this->withoutExceptionHandling();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Multiple primary actions');
        $this->page('/admin/actions');
    }

    public function test_parameters_are_prepared_without_effects_then_revalidated_and_whitelisted(): void
    {
        $this->actingAs($this->user());
        $record = $this->record(['published_on' => '2026-10-23']);
        $calls = 0;
        ActionResource::$rows = [
            Action::make('publish')->form(Form::make()->schema([Tabs::make('params')->schema([Tab::make('date')->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal')->schema([Date::make('date')->rules(['required'])])])]), Tab::make('text')->schema([Text::make('title')->rules(['nullable'])])])]))->fillForm(fn ($record) => ['date' => $record->published_on])->action(function ($record, $data) use (&$calls) {
                $calls++;
                $this->assertSame(['date' => '2026-10-24'], $data);
                $record->update(['status' => 'published']);
            }),
        ];
        $invocation = $this->invocation($record);
        $this->prepare('publish', $invocation)->assertOk()->assertJsonPath('form.values.date', '2026-10-23')->assertJsonPath('form.values.title', '')->assertJsonPath('form.schema.0.kind', 'tabs')->assertJsonPath('form.schema.0.schema.0.schema.0.schema.0.kind', 'form-layout')->assertJsonMissingPath('form.fields');
        $this->assertSame(0, $calls);
        $this->post('/admin/actions/_actions/publish', [...$invocation, 'data' => ['date' => 'invalid']])->assertRedirect()->assertSessionHasErrors('date', errorBag: 'laraloopAction');
        $this->assertSame(0, $calls);
        $this->post('/admin/actions/_actions/publish', [...$invocation, 'data' => ['date' => '2026-10-24', 'user_id' => 9]])->assertRedirect('/admin/actions?filters=%5B%5D&page=2&sort=title&per_page=10');
        $this->assertSame(1, $calls);
        $this->assertSame('First post', $record->fresh()->title);
        $this->assertSame('2026-10-23', $record->fresh()->published_on->format('Y-m-d'));
        $this->assertSame('published', $record->fresh()->status);
        $this->assertSame('Operation completed', Inertia::getFlashed()['laraloop']['toast']['message']);
    }

    public function test_validated_index_origin_preserves_return_parameters_and_ignores_unknown_fields(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        $calls = 0;
        ActionResource::$rows = [
            Action::make('run')->form(Form::make()->schema([Text::make('note')->rules(['required'])]))->action(function ($subject) use ($record, &$calls) {
                $this->assertSame($record->id, $subject->id);
                $calls++;
            }),
        ];
        $input = $this->invocation($record);
        $input['origin']['query']['selection'] = '{';
        $origin = '/admin/actions?'.http_build_query(['filters' => '[]', 'page' => 2, 'sort' => 'title', 'per_page' => 10]);
        $this->post('/admin/actions/_actions/run', $input)->assertRedirect($origin)->assertSessionHasErrors('note', errorBag: 'laraloopAction');
        $this->assertSame(0, $calls);
        $this->post('/admin/actions/_actions/run', [...$input, 'data' => ['note' => 'Valid']])->assertRedirect('/admin/actions?filters=%5B%5D&page=2&sort=title&per_page=10');
        $this->assertSame(1, $calls);
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->post('/admin/actions/_actions/run', $input)->assertRedirect($origin)->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->actingAs($this->user());
        ActionResource::$rows[0]->action(fn () => redirect('/chosen'));
        $this->post('/admin/actions/_actions/run', [...$input, 'data' => ['note' => 'Valid']])->assertRedirect('/chosen');
        $missing = $input;
        unset($missing['origin']['query']['filters']);
        $this->prepare('run', $missing)->assertUnprocessable();
        $this->post('/admin/actions/_actions/run', $missing)->assertBadRequest();
    }

    public function test_index_bulk_origin_accepts_absent_or_null_sort_but_rejects_unknown_sort(): void
    {
        $this->actingAs($this->user());
        $selected = $this->record();
        $unselected = $this->record();
        $calls = 0;
        ActionResource::$bulk = [
            Action::make('run')->authorize('update')
                ->form(Form::make()->schema([Text::make('note')->rules(['required'])]))
                ->action(function ($records, $data) use ($selected, &$calls): void {
                    $this->assertSame([$selected->id], $records->modelKeys());
                    $calls++;
                    $records->first()->update(['creation_note' => $data['note']]);
                }),
        ];
        foreach ([[], ['sort' => null], ['sort' => '-title']] as $sort) {
            $input = ['target' => ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => [(string) $selected->id]]],
                'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1, ...$sort]], 'data' => ['note' => 'Saved']];
            $get = $input;
            if (array_key_exists('sort', $sort) && $sort['sort'] === null) {
                // Query strings carry the nullable Action value as an empty string.
                $get['origin']['query']['sort'] = '';
            }
            $before = $calls;
            $this->prepare('run', $get)->assertOk()->assertJsonPath('key', 'run');
            $this->assertSame($before, $calls);
            $return = ['filters' => '[]', 'page' => 1];
            if (isset($sort['sort'])) {
                $return['sort'] = $sort['sort'];
            }
            $this->post('/admin/actions/_actions/run', $input)->assertRedirect('/admin/actions?'.http_build_query($return));
            $this->assertSame($before + 1, $calls);
            $this->assertSame('Saved', $selected->fresh()->creation_note);
            $this->assertNull($unselected->fresh()->creation_note);
        }
        $input['origin']['query']['sort'] = 'unknown';
        $this->prepare('run', $input)->assertUnprocessable();
        $this->post('/admin/actions/_actions/run', $input)->assertBadRequest();
        $this->assertSame(3, $calls);
    }

    public function test_direct_requests_cannot_bypass_scope_origin_or_changed_permissions(): void
    {
        $record = $this->record();
        ActionResource::$rows = [
            Action::make('run')->form(Form::make())->disabledWhenUnauthorized()->action(fn () => $this->fail('Unauthorized callback')),
        ];
        ActionResource::$edit = [
            Action::make('run')->form(Form::make())->disabledWhenUnauthorized()->action(fn () => $this->fail('Unauthorized callback')),
        ];
        ActionResource::$detail = [
            Action::make('run')->form(Form::make())->disabledWhenUnauthorized()->action(fn () => $this->fail('Unauthorized callback')),
        ];
        $invocation = $this->invocation($record);
        $this->prepare('run', $invocation)->assertUnauthorized();
        $this->actingAs($this->user());
        $this->prepare('run', $invocation)->assertOk();
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->post('/admin/actions/_actions/run', $invocation)->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->prepare('run', $invocation)->assertForbidden()->assertJsonPath('message', 'Not allowed');
        $this->page('/admin/actions')->assertJsonPath('props.table.rows.0.actions.0.disabled', true)->assertJsonPath('props.table.rows.0.actions.0.denial', 'Not allowed');
        $this->post('/admin/actions/_actions/run', $this->invocation($record, 'edit'))->assertForbidden();
        $this->actingAs($this->user(['read_posts' => false]));
        $this->post('/admin/actions/_actions/run', $this->invocation($record, 'detail'))->assertForbidden();
        $foreign = $this->record(['user_id' => 8]);
        $this->prepare('run', $this->invocation($foreign))->assertNotFound();
        $this->post('/admin/actions/_actions/run', $this->invocation($foreign))->assertNotFound();
        $this->post('/admin/actions/_actions/missing', $invocation)->assertNotFound();
        $this->prepare('run', ['target' => ['kind' => 'standalone'], 'origin' => ['page' => 'index']])->assertUnprocessable();
        $this->post('/admin/actions/_actions/run', [...$invocation, 'origin' => ['page' => 'https://evil.test']])->assertBadRequest();
        $this->post('/admin/actions/_actions/run', [...$invocation, 'origin' => ['page' => 'index', 'query' => ['filters' => '{', 'page' => 1]]])->assertBadRequest();
        $this->actingAs($this->user(['view_posts' => false]));
        $this->prepare('run', $invocation)->assertForbidden();
        $this->post('/admin/actions/_actions/run', $invocation)->assertForbidden();
    }

    public function test_standalone_callbacks_and_redirects_use_explicit_context(): void
    {
        $this->actingAs($this->user());
        $calls = 0;
        ActionResource::$standalone = [
            Action::make('new')->authorize('create')->form(fn () => Form::make()->schema([Text::make('title')->rules(['required'])]))->fillForm(fn () => ['title' => 'Draft'])->action(function (array $data) use (&$calls) {
                $calls++;
                Notification::make('Specific outcome')->toast();

                return redirect('/chosen');
            }),
            CreateAction::make(),
        ];
        $input = ['target' => ['kind' => 'standalone'], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]], 'data' => ['title' => 'New']];
        $this->prepare('new', $input)->assertOk()->assertJsonPath('form.values.title', 'Draft');
        $this->post('/admin/actions/_actions/new', $input)->assertRedirect('/chosen');
        $this->assertSame(1, $calls);
        $this->assertSame('Specific outcome', Inertia::getFlashed()['laraloop']['toast']['message']);
        $this->post('/admin/actions/_actions/create', $input)->assertNotFound();
        $this->post('/admin/actions/_actions/new', [...$input, 'origin' => ['page' => 'edit']])->assertBadRequest();
    }

    public function test_application_validation_uses_action_bag_and_exceptions_remove_success_without_retry_or_rollback(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        ActionResource::$edit = [
            Action::make('validate')->action(fn () => throw ValidationException::withMessages(['title' => 'Action title error'])),
        ];
        $this->post('/admin/actions/_actions/validate', $this->invocation($record, 'edit'))->assertRedirect('/admin/actions/'.$record->id.'/edit')->assertSessionHasErrors('title', errorBag: 'laraloopAction')->assertSessionDoesntHaveErrors('title', errorBag: 'laraloopResource');
        $calls = 0;
        ActionResource::$rows = [
            Action::make('fail')->action(function ($record) use (&$calls) {
                $calls++;
                $record->update(['status' => 'published']);
                Notification::make('Should disappear')->success()->toast();
                throw new \RuntimeException('Execution failed');
            }),
        ];
        $this->post('/admin/actions/_actions/fail', $this->invocation($record))->assertServerError();
        $this->assertSame(1, $calls);
        $this->assertSame('published', $record->fresh()->status);
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
    }

    public static function defaultActionAbilities(): array
    {
        return ['normal' => ['runAction', false], 'destructive' => ['runDestructiveAction', true]];
    }

    #[DataProvider('defaultActionAbilities')]
    public function test_explicit_abilities_never_use_default_fallbacks(string $ability, bool $destructive): void
    {
        $this->actingAs($this->user());
        Gate::policy(Post::class, FallbackActionPolicy::class);
        $record = $this->record();
        $origin = $this->invocation($record)['origin'];
        $targets = [
            'record' => ['kind' => 'record', 'recordKey' => (string) $record->getRouteKey()],
            'bulk' => ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => [(string) $record->getRouteKey()]]],
            'standalone' => ['kind' => 'standalone'],
        ];
        foreach ($targets as $kind => $target) {
            $calls = 0;
            $action = Action::make('run')->authorize($ability)->form(Form::make())->action(function () use (&$calls): void {
                $calls++;
            });
            $group = $kind === 'record' ? 'rows' : $kind;
            ActionResource::$rows = ActionResource::$bulk = ActionResource::$standalone = [];
            if ($destructive) {
                $action->destructive();
            }
            if ($kind === 'record') {
                $action->disabledWhenUnauthorized();
            }
            ActionResource::${$group} = [$action];
            $metadata = $this->page('/admin/actions')->assertOk();
            if ($kind === 'record') {
                $metadata->assertJsonPath('props.table.rows.0.actions.0.disabled', true)->assertJsonPath('props.table.rows.0.actions.0.denial', 'Not allowed');
            } elseif ($kind === 'standalone') {
                $metadata->assertJsonCount(0, 'props.actions.header');
            } else {
                $metadata->assertJsonCount(1, 'props.actions.bulk'); // Bulk metadata never preauthorizes a selection.
            }
            $invocation = ['target' => $target, 'origin' => $origin];
            $this->prepare('run', $invocation)->assertForbidden()->assertJsonPath('message', 'Not allowed');
            $this->post('/admin/actions/_actions/run', $invocation)->assertSessionHasErrors(['_action' => 'Not allowed'], errorBag: 'laraloopAction');
            $this->assertSame(0, $calls);
            $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());

            if ($kind === 'standalone') {
                continue;
            } // Standalone always requires an explicit ability.
            $implicit = Action::make('run')->form(Form::make())->action(function () use (&$calls): void {
                $calls++;
            });

            if ($destructive) {
                $implicit->destructive();
            }
            ActionResource::${$group} = [$implicit];
            if ($kind === 'record') {
                $this->page('/admin/actions')->assertJsonPath('props.table.rows.0.actions.0.disabled', false);
            }
            $this->prepare('run', $invocation)->assertOk();
            $this->post('/admin/actions/_actions/run', $invocation)->assertRedirect()->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
            $this->assertSame(1, $calls);
            Inertia::pullFlashed();
        }
    }

    public function test_route_keys_and_special_denials_are_preserved(): void
    {
        $this->actingAs($this->user());
        $record = $this->record(['title' => 'route-key']);
        ActionResource::$rows = [
            Action::make('run')->action(fn ($record) => $record->update(['status' => 'published']) ? null : null),
        ];
        $input = $this->invocation($record);
        $input['target']['recordKey'] = 'route-key';
        $this->post('/admin/route-actions/_actions/run', $input)->assertRedirect();
        $this->assertSame('published', $record->fresh()->status);
        Gate::policy(Post::class, SpecialActionPolicy::class);
        $this->post('/admin/actions/_actions/run', $this->invocation($record))->assertNotFound();
        $this->page('/admin/actions')->assertJsonCount(0, 'props.table.rows.0.actions');
    }
}
class SpecialActionPolicy extends PostPolicy
{
    public function runAction($user, $post): Response
    {
        return Response::denyAsNotFound('Secret');
    }
}

class FallbackActionPolicy extends PostPolicy
{
    public function update($user, ?Post $post = null): bool
    {
        return true;
    }

    public function delete($user, ?Post $post = null): bool
    {
        return true;
    }
}
