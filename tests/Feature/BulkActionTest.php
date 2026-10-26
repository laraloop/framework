<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\TestCase;

class BulkActionTest extends TestCase
{
    private function invocation(array $selection, array $filters = []): array
    {
        return ['target' => ['kind' => 'bulk', 'selection' => $selection], 'origin' => ['page' => 'index', 'query' => ['filters' => json_encode($filters), 'page' => 2, 'sort' => 'title']]];
    }

    public function test_page_size_preserves_returns_without_limiting_targets_and_invalid_origin_never_executes(): void
    {
        $this->actingAs($this->user());
        for ($i = 0; $i < 31; $i++) {
            $this->record();
        }
        $calls = 0;
        ActionResource::$definitions = [Action::make('run')->bulk()->form(Form::make()->fields([Text::make('note')->rules(['required'])]))->action(function (Collection $records) use (&$calls) {
            $this->assertCount(31, $records);
            $calls++;
        })];
        $input = $this->invocation(['mode' => 'all', 'included' => [], 'excluded' => []]);
        $input['origin']['query']['per_page'] = 10;
        $origin = '/admin/actions?filters=%5B%5D&page=2&sort=title&per_page=10';
        $this->post('/admin/actions/_actions/run', $input)->assertRedirect($origin)->assertSessionHasErrors('note', errorBag: 'laraloopAction');
        $this->post('/admin/actions/_actions/run', [...$input, 'data' => ['note' => 'Valid']])->assertRedirect($origin);
        $this->assertSame(1, $calls);
        foreach ([null, '', 20, '10.5', [10], true] as $invalid) {
            $input['origin']['query']['per_page'] = $invalid;
            $this->post('/admin/actions/_actions/run', [...$input, 'data' => ['note' => 'Valid']])->assertBadRequest();
        }
        $input['origin']['query']['per_page'] = 20;
        $this->getJson('/admin/actions/_actions/run/form?'.http_build_query($input))->assertUnprocessable();
        $this->assertSame(1, $calls);
    }

    public function test_explicit_ids_use_common_scope_route_keys_and_one_complete_callback(): void
    {
        $this->actingAs($this->user());
        $draft = $this->record(['title' => 'draft-key']);
        $published = $this->record(['title' => 'published-key', 'status' => 'published']);
        $foreign = $this->record(['title' => 'foreign-key', 'user_id' => 2]);
        $calls = 0;
        ActionResource::$definitions = [Action::make('run')->bulk()->action(function (Collection $records, array $data) use (&$calls, $draft, $published) {
            $calls++;
            $this->assertEqualsCanonicalizing([$draft->id, $published->id], $records->modelKeys());
            $this->assertSame([], $data);
        })];
        $input = $this->invocation(['mode' => 'ids', 'ids' => [(string) $draft->id, (string) $published->id, (string) $draft->id]]);
        $this->post('/admin/action-published/_actions/run', $input)->assertRedirect();
        $this->assertSame(1, $calls);
        foreach ([['mode' => 'ids', 'ids' => [(string) $draft->id, (string) $foreign->id]], ['mode' => 'ids', 'ids' => ['999']]] as $selection) {
            $this->post('/admin/actions/_actions/run', $this->invocation($selection))->assertNotFound();
        }
        $this->assertSame(1, $calls);
        $this->post('/admin/route-actions/_actions/run', $this->invocation(['mode' => 'ids', 'ids' => ['draft-key', 'published-key']]))->assertRedirect();
        $this->assertSame(2, $calls);
    }

    public function test_global_selection_reuses_index_query_filters_and_exclusions_at_execution_time(): void
    {
        $this->actingAs($this->user());
        $first = $this->record(['title' => 'Atlas A', 'status' => 'published']);
        $excluded = $this->record(['title' => 'Atlas B', 'status' => 'published']);
        $this->record(['title' => 'Atlas draft']);
        $this->record(['title' => 'Outside', 'status' => 'published']);
        $this->record(['title' => 'Atlas foreign', 'status' => 'published', 'user_id' => 2]);
        $calls = 0;
        $seen = [];
        ActionResource::$definitions = [Action::make('run')->bulk()->form(fn (Collection $records) => Form::make()->fields([Text::make('note')->rules(['required'])]))->fillForm(fn (Collection $records) => ['note' => (string) $records->count()])->action(function (Collection $records, array $data) use (&$calls, &$seen) {
            $calls++;
            $seen = $records->modelKeys();
            $this->assertSame(['note' => 'Validated'], $data);
        })];
        $input = $this->invocation(['mode' => 'all', 'included' => [], 'excluded' => [(string) $excluded->id, '999']], [['field' => '__search', 'operator' => Operator::CONTAINS, 'value' => ['type' => 'string', 'value' => 'Atlas']]]);
        $this->getJson('/admin/action-published/_actions/run/form?'.http_build_query($input))->assertOk()->assertJsonPath('form.values.note', '1');
        $this->assertSame(0, $calls);
        $unexcluded = $input;
        $unexcluded['target']['selection']['excluded'] = [];
        $this->getJson('/admin/action-published/_actions/run/form?'.http_build_query($unexcluded))->assertOk()->assertJsonPath('form.values.note', '2');
        $added = $this->record(['title' => 'Atlas new', 'status' => 'published']);
        $this->post('/admin/action-published/_actions/run', [...$input, 'data' => ['note' => 'Validated', 'extra' => 'ignored']])->assertRedirect();
        $this->assertSame(1, $calls);
        $this->assertSame([$first->id, $added->id], $seen);
        foreach ([[], ['filters' => '{', 'page' => 1], ['filters' => '[]', 'page' => 1, 'sort' => 'user_id']] as $query) {
            $invalid = [...$input, 'origin' => ['page' => 'index', 'query' => $query]];
            $this->post('/admin/actions/_actions/run', $invalid)->assertBadRequest();
            $this->getJson('/admin/actions/_actions/run/form?'.http_build_query($invalid))->assertUnprocessable();
        }
        $this->assertSame(1, $calls);
    }

    public function test_global_includes_previous_ids_but_never_skips_unresolvable_explicit_keys(): void
    {
        $this->actingAs($this->user());
        $matching = $this->record(['title' => 'Atlas match', 'status' => 'published']);
        $previous = $this->record(['title' => 'Previous']);
        $excluded = $this->record(['title' => 'Atlas excluded', 'status' => 'published']);
        $foreign = $this->record(['user_id' => 2]);
        $calls = 0;
        ActionResource::$definitions = [Action::make('run')->bulk()->skipUnauthorizedRecords()->form(Form::make())->action(function (Collection $records) use (&$calls, $matching, $previous) {
            $calls++;
            $this->assertEqualsCanonicalizing([$matching->id, $previous->id], $records->modelKeys());
        })];
        $selection = ['mode' => 'all', 'included' => [(string) $previous->id, (string) $matching->id, (string) $previous->id, (string) $excluded->id], 'excluded' => [(string) $excluded->id]];
        $input = $this->invocation($selection);
        $this->getJson('/admin/action-published/_actions/run/form?'.http_build_query($input))->assertOk();
        $this->post('/admin/action-published/_actions/run', $input)->assertRedirect();
        $this->assertSame(1, $calls);
        foreach ([(string) $foreign->id, 'missing'] as $key) {
            $invalid = $input;
            $invalid['target']['selection']['included'][] = $key;
            $this->getJson('/admin/action-published/_actions/run/form?'.http_build_query($invalid))->assertNotFound();
            $this->post('/admin/action-published/_actions/run', $invalid)->assertNotFound();
            $invalid['target']['selection']['excluded'][] = $key;
            $this->post('/admin/action-published/_actions/run', $invalid)->assertRedirect();
        }
        $this->assertSame(3, $calls);
        foreach (['included', 'excluded'] as $list) {
            $invalid = $input;
            unset($invalid['target']['selection'][$list]);
            $this->post('/admin/action-published/_actions/run', $invalid)->assertBadRequest();
            $invalid['target']['selection'][$list] = 'invalid';
            $this->getJson('/admin/action-published/_actions/run/form?'.http_build_query($invalid))->assertUnprocessable();
        }
        $this->assertSame(3, $calls);
    }

    public function test_denials_block_before_any_effect_or_skip_once_with_anonymous_counts(): void
    {
        $this->actingAs($this->user());
        Gate::policy(Post::class, BulkPolicy::class);
        $allowed = $this->record();
        $denied = $this->record(['status' => 'published']);
        $calls = 0;
        $callback = function (Collection $records) use (&$calls, $allowed) {
            $calls++;
            $this->assertSame([$allowed->id], $records->modelKeys());
        };
        ActionResource::$definitions = [Action::make('block')->bulk()->authorize('publish')->form(Form::make())->action($callback), Action::make('skip')->bulk()->authorize('publish')->skipUnauthorizedRecords()->form(Form::make())->action($callback)];
        $input = $this->invocation(['mode' => 'ids', 'ids' => [(string) $allowed->id, (string) $denied->id]]);
        $this->post('/admin/actions/_actions/block', $input)->assertSessionHasErrors(['_action' => 'Not allowed'], errorBag: 'laraloopAction');
        $this->getJson('/admin/actions/_actions/block/form?'.http_build_query($input))->assertForbidden();
        $this->assertSame(0, $calls);
        $this->getJson('/admin/actions/_actions/skip/form?'.http_build_query($input))->assertOk()->assertJsonPath('excludedCount', 1);
        $this->post('/admin/actions/_actions/skip', $input)->assertRedirect();
        $this->assertSame(1, $calls);
        $this->assertSame('Operation completed', Inertia::getFlashed()['laraloop']['toast']['message']);
        $this->assertSame(['message' => '1 records excluded by authorization.', 'tone' => 'warning'], Inertia::getFlashed()['laraloop']['banner']);
        $this->assertSame('draft', $allowed->fresh()->status); // Authorized is not the number modified.
        Inertia::pullFlashed();
        foreach ([['mode' => 'ids', 'ids' => []], ['mode' => 'ids', 'ids' => [(string) $denied->id]], ['mode' => 'all', 'included' => [], 'excluded' => [(string) $allowed->id, (string) $denied->id]]] as $selection) {
            $empty = $this->invocation($selection);
            $prepared = $this->getJson('/admin/actions/_actions/skip/form?'.http_build_query($empty))->assertUnprocessable()->assertJsonMissingPath('form');
            if (($selection['ids'] ?? null) !== []) {
                $prepared->assertJsonPath('errors._action.0', 'No authorized records to process.');
            }
            $this->post('/admin/actions/_actions/skip', $empty)->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        }
        $this->assertSame(1, $calls);
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
    }
}
class BulkPolicy extends PostPolicy
{
    public function publish($user, $record): bool
    {
        return $record->status === 'draft';
    }
}
