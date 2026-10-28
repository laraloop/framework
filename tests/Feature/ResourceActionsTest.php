<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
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

    public function test_metadata_replaces_crud_links_and_resolves_current_registration_without_loading_forms(): void
    {
        $this->actingAs($this->user());
        $record = $this->record(['status' => 'published']);
        ActionResource::$definitions = [CreateAction::make(), ViewAction::make()->icon('laraloop:view')->iconButton(), EditAction::make(), Action::make('inspect')->authorize('view')->url(fn ($record) => '/host/'.$record->id), Action::make('params')->form(fn () => throw new \LogicException('Eager form'))->action(fn () => null)->onPages('edit', 'index')];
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
        ActionResource::$definitions = [CreateAction::make(), Action::make('open')->standalone()->authorize('viewAny')->url('/host')];
        $this->page('/admin/actions')->assertJsonCount(1, 'props.actions.header')->assertJsonPath('props.actions.header.0.primary', false);
        ActionResource::$definitions[1]->primary();
        $this->withoutExceptionHandling();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Multiple primary Index actions');
        $this->page('/admin/actions');
    }

    public function test_parameters_are_prepared_without_effects_then_revalidated_and_whitelisted(): void
    {
        $this->actingAs($this->user());
        $record = $this->record(['published_on' => '2026-10-23']);
        $calls = 0;
        ActionResource::$definitions = [Action::make('publish')->form(Form::make()->schema([Tabs::make('params')->schema([Tab::make('date')->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal')->schema([Date::make('date')->rules(['required'])])])]), Tab::make('text')->schema([Text::make('title')->rules(['nullable'])])])]))->fillForm(fn ($record) => ['date' => $record->published_on])->action(function ($record, $data) use (&$calls) {
            $calls++;
            $this->assertSame(['date' => '2026-10-24'], $data);
            $record->update(['status' => 'published']);
        })];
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
        ActionResource::$definitions = [Action::make('run')->form(Form::make()->schema([Text::make('note')->rules(['required'])]))->action(function ($subject) use ($record, &$calls) {
            $this->assertSame($record->id, $subject->id);
            $calls++;
        })];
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
        ActionResource::$definitions[0]->action(fn () => redirect('/chosen'));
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
        ActionResource::$definitions = [Action::make('run')->bulk()->authorize('update')
            ->form(Form::make()->schema([Text::make('note')->rules(['required'])]))
            ->action(function ($records, $data) use ($selected, &$calls): void {
                $this->assertSame([$selected->id], $records->modelKeys());
                $calls++;
                $records->first()->update(['creation_note' => $data['note']]);
            })];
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
        ActionResource::$definitions = [Action::make('run')->onPages('index', 'edit', 'detail')->form(Form::make())->disabledWhenUnauthorized()->action(fn () => $this->fail('Unauthorized callback'))];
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
        ActionResource::$definitions = [Action::make('new')->standalone()->authorize('create')->form(fn () => Form::make()->schema([Text::make('title')->rules(['required'])]))->fillForm(fn () => ['title' => 'Draft'])->action(function (array $data) use (&$calls) {
            $calls++;
            Notification::make('Specific outcome')->toast();

            return redirect('/chosen');
        }), CreateAction::make()];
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
        ActionResource::$definitions = [Action::make('validate')->onPages('edit')->action(fn () => throw ValidationException::withMessages(['title' => 'Action title error']))];
        $this->post('/admin/actions/_actions/validate', $this->invocation($record, 'edit'))->assertRedirect('/admin/actions/'.$record->id.'/edit')->assertSessionHasErrors('title', errorBag: 'laraloopAction')->assertSessionDoesntHaveErrors('title', errorBag: 'laraloopResource');
        $calls = 0;
        ActionResource::$definitions = [Action::make('fail')->action(function ($record) use (&$calls) {
            $calls++;
            $record->update(['status' => 'published']);
            Notification::make('Should disappear')->success()->toast();
            throw new \RuntimeException('Execution failed');
        })];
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
            if ($kind !== 'record') {
                $action->{$kind}();
            }
            if ($destructive) {
                $action->destructive();
            }
            if ($kind === 'record') {
                $action->disabledWhenUnauthorized();
            }
            ActionResource::$definitions = [$action];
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
            if ($kind === 'bulk') {
                $implicit->bulk();
            }
            if ($destructive) {
                $implicit->destructive();
            }
            ActionResource::$definitions = [$implicit];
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
        ActionResource::$definitions = [Action::make('run')->action(fn ($record) => $record->update(['status' => 'published']) ? null : null)];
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
