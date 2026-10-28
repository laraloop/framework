<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\RelatedParentResource;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\TestCase;

class ResourceRelationBulkActionsTest extends TestCase
{
    private int $calls = 0;

    private array $keys = [];

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelatedProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->integer('tenant');
            $table->string('parent_title');
            $table->string('body');
            $table->boolean('approved')->default(true);
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007', 'status' => 'published']);
        RelatedResource::$standalone = [CreateAction::make()];
        RelatedResource::$rows = [ViewAction::make()];
        RelatedResource::$bulk = [$this->command()];
    }

    private function command(): Action
    {
        return Action::make('prefix')->authorize('update')->form(Form::make()->schema([Text::make('prefix')->rules(['required'])]))
            ->action(function (Collection $records, array $data): void {
                $this->calls++;
                $this->keys = $records->map(fn ($record) => $record->slug)->all();
                foreach ($records as $record) {
                    $this->assertTrue($record->relationLoaded('post'));
                    $this->assertSame(1, $record->post_count);
                    $record->update(['body' => $data['prefix'].' '.$record->body]);
                }
            });
    }

    private function child(string $slug, array $extra = []): LookupComment
    {
        return LookupComment::create(['slug' => $slug, 'body' => 'Match '.$slug, 'parent_title' => '0007', 'tenant' => 1, ...$extra]);
    }

    private function invocation(array $selection = ['mode' => 'all', 'excluded' => []], array $query = []): array
    {
        return ['target' => ['kind' => 'bulk', 'selection' => $selection], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 2, 'per_page' => 10, 'sort' => '-body', ...$query]], 'data' => ['prefix' => 'Done ']];
    }

    private function endpoint(string $action = 'prefix'): string
    {
        return '/related/parents/0007/comments/_actions/'.$action;
    }

    public function test_related_host_predicate_keeps_parent_scope_and_authorization_counts(): void
    {
        $this->child('allowed', ['approved' => false]);
        $this->child('denied', ['approved' => false]);
        $this->child('already-approved');
        $this->child('foreign', ['parent_title' => 'other']);
        Gate::define('prefixPermission', fn ($user, $record) => $record->slug === 'allowed');
        RelatedResource::$bulk = [$this->command()->authorize('prefixPermission')->applicableWhen(fn ($record): bool => ! $record->approved)->skipUnauthorizedRecords()];
        $input = $this->invocation();
        $this->getJson($this->endpoint().'/form?'.http_build_query($input))->assertOk()->assertJsonPath('excludedCount', 1);
        $this->post($this->endpoint(), $input)->assertRedirect();
        $this->assertSame(1, $this->calls);
        $this->assertSame(['allowed'], $this->keys);
        foreach (['already-approved' => 'No records to process.', 'denied' => 'No authorized records to process.'] as $key => $message) {
            $empty = $this->invocation(['mode' => 'ids', 'ids' => [$key]]);
            $this->getJson($this->endpoint().'/form?'.http_build_query($empty))->assertUnprocessable()->assertJsonPath('message', $message);
            $this->post($this->endpoint(), $empty)->assertSessionHasErrors(['_action' => $message], errorBag: 'laraloopAction');
        }
        $this->post($this->endpoint(), $this->invocation(['mode' => 'ids', 'ids' => ['foreign']]))->assertNotFound();
        $this->assertSame(1, $this->calls);
    }

    public function test_inherited_actions_use_contextual_urls_and_all_filtered_rows_not_index_or_page(): void
    {
        foreach (range(1, 26) as $n) {
            $this->child(sprintf('000%02d', $n));
        }
        $this->child('foreign', ['parent_title' => 'other']);
        $this->child('tenant', ['tenant' => 9]);
        $this->child('local', ['body' => 'filtered']);
        $this->child('search', ['body' => 'Unmatched']);
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0 = 1'));
        $props = $this->page('/related/parents/0007/comments')->assertOk()->json('props');
        $this->assertSame($this->endpoint(), $props['relation']['bulkActions'][0]['behavior']['submitUrl']);
        $this->assertSame($this->endpoint().'/form', $props['relation']['bulkActions'][0]['behavior']['formUrl']);
        $filters = json_encode([['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Match ']]]);
        $input = $this->invocation(['mode' => 'all', 'excluded' => ['00001']], ['filters' => $filters]);
        $this->getJson($this->endpoint().'/form?'.http_build_query($input))->assertOk()->assertJsonPath('key', 'prefix');
        $this->post($this->endpoint(), [...$input, 'data' => []])->assertSessionHasErrors('prefix', errorBag: 'laraloopAction');
        $this->assertSame(0, $this->calls);
        $this->post($this->endpoint(), $input)->assertRedirect('/related/parents/0007/comments?'.http_build_query(['filters' => $filters, 'page' => 2, 'sort' => '-body', 'per_page' => 10]));
        $this->assertSame(1, $this->calls);
        $this->assertCount(25, $this->keys);
        $this->assertNotContains('00001', $this->keys);
        $this->assertSame(4, LookupComment::withoutGlobalScopes()->where('body', 'not like', 'Done %')->where('body', '!=', 'filtered')->count());
        $this->page('/related/comments')->assertJsonPath('props.table.pagination.total', 0);
    }

    public function test_related_bulk_origin_accepts_absent_or_null_sort_and_keeps_its_return_context(): void
    {
        $selected = $this->child('00001');
        $unselected = $this->child('00002');
        $foreign = $this->child('foreign', ['parent_title' => 'other']);
        foreach ([[], ['sort' => null], ['sort' => '-body']] as $sort) {
            $input = $this->invocation(['mode' => 'ids', 'ids' => ['00001']]);
            unset($input['origin']['query']['sort']);
            $input['origin']['query'] = [...$input['origin']['query'], ...$sort];
            $get = $input;
            if (array_key_exists('sort', $sort) && $sort['sort'] === null) {
                $get['origin']['query']['sort'] = '';
            }
            $before = $this->calls;
            $this->getJson($this->endpoint().'/form?'.http_build_query($get))->assertOk()->assertJsonPath('key', 'prefix');
            $this->assertSame($before, $this->calls);
            $return = ['filters' => '[]', 'page' => 2];
            if (isset($sort['sort'])) {
                $return['sort'] = $sort['sort'];
            }
            $return['per_page'] = 10;
            $this->post($this->endpoint(), $input)->assertRedirect('/related/parents/0007/comments?'.http_build_query($return));
            $this->assertSame($before + 1, $this->calls);
            $this->assertSame(['00001'], $this->keys);
            $this->assertStringStartsWith('Done ', $selected->fresh()->body);
            $this->assertSame('Match 00002', $unselected->fresh()->body);
            $this->assertSame('Match foreign', $foreign->fresh()->body);
        }
    }

    public function test_explicit_ids_are_checked_before_skips_and_query_errors_before_child_reads(): void
    {
        $this->child('00001');
        $this->child('foreign', ['parent_title' => 'other']);
        RelatedResource::$bulk = [$this->command()->skipUnauthorizedRecords()];
        $this->post($this->endpoint(), $this->invocation(['mode' => 'ids', 'ids' => ['00001', 'foreign']]))->assertNotFound();
        $this->post($this->endpoint(), $this->invocation(['mode' => 'ids', 'ids' => ['00001']]))->assertRedirect();
        $this->assertSame(['00001'], $this->keys);
        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach (['filters' => '{', 'sort' => 'tenant', 'page' => 0, 'per_page' => 99] as $key => $value) {
            $input = $this->invocation(query: [$key => $value]);
            $this->getJson($this->endpoint().'/form?'.http_build_query($input))->assertUnprocessable();
            $this->post($this->endpoint(), $input)->assertBadRequest();
        }
        RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(fn ($table) => $table->searchable([])->filters([]))];
        $removed = $this->invocation(query: ['filters' => json_encode([['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Match']]])]);
        $this->getJson($this->endpoint().'/form?'.http_build_query($removed))->assertUnprocessable();
        $this->post($this->endpoint(), $removed)->assertBadRequest();
        $this->assertCount(0, array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "lookup_comments"')));
        $this->assertSame(1, $this->calls);
    }

    public function test_context_and_policies_are_rechecked_on_get_post_without_parent_update_or_add(): void
    {
        $this->child('00001');
        $input = $this->invocation();
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false], ['view_comments' => false], ['manage_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->getJson($this->endpoint().'/form?'.http_build_query($input))->assertForbidden();
            $response = $this->post($this->endpoint(), $input);
            isset($flags['manage_comments']) ? $response->assertSessionHasErrors('_action', errorBag: 'laraloopAction') : $response->assertForbidden();
        }
        $this->assertSame(0, $this->calls);
        $this->actingAs($this->user(['manage_posts' => false]));
        Gate::define('addLookupComment', fn () => false);
        $this->getJson($this->endpoint().'/form?'.http_build_query($input))->assertOk();
        $this->post($this->endpoint(), $input)->assertRedirect();
        $this->assertSame(1, $this->calls);
        $this->record(['title' => 'foreign-parent', 'user_id' => 9]);
        $this->post(str_replace('0007', 'foreign-parent', $this->endpoint()), $input)->assertNotFound();
    }

    public function test_skip_empty_denial_override_and_explicit_redirect(): void
    {
        $this->child('00001');
        $this->child('00002');
        Gate::define('prefixAllowed', fn ($user, $record) => $record->slug === '00001');
        RelatedResource::$bulk = [$this->command()->authorize('prefixAllowed')];
        $this->getJson($this->endpoint().'/form?'.http_build_query($this->invocation()))->assertForbidden();
        RelatedResource::$bulk = [$this->command()->authorize('prefixAllowed')->skipUnauthorizedRecords()];
        $this->getJson($this->endpoint().'/form?'.http_build_query($this->invocation()))->assertOk()->assertJsonPath('excludedCount', 1);
        $this->post($this->endpoint(), $this->invocation())->assertRedirect();
        $this->assertSame(['00001'], $this->keys);
        $this->getJson($this->endpoint().'/form?'.http_build_query($this->invocation(['mode' => 'ids', 'ids' => ['00002']])))->assertUnprocessable()->assertJsonPath('message', 'No authorized records to process.');
        RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(fn ($table) => $table->bulkActions([]))];
        $this->page('/related/parents/0007/comments')->assertJsonPath('props.relation.bulkActions', []);
        $this->post($this->endpoint(), $this->invocation())->assertNotFound();
        RelatedParentResource::$definitions = null;
        $this->post($this->endpoint('view'), $this->invocation())->assertNotFound();
        $this->post($this->endpoint(), [...$this->invocation(), 'origin' => ['page' => 'detail']])->assertBadRequest();
        RelatedResource::$bulk = [Action::make('prefix')->authorize('update')->action(fn () => redirect('/explicit'))];
        $this->post($this->endpoint(), $this->invocation(['mode' => 'ids', 'ids' => ['00001']]))->assertRedirect('/explicit');
    }

    public function test_override_revalidates_model_and_rejects_unsupported_targets(): void
    {
        $this->child('00001');
        foreach ([false, true] as $local) {
            $record = Action::make('record')->url('/generic-link');
            $standalone = Action::make('standalone')->authorize('create')->form(Form::make())->action(fn () => $this->fail('Unsupported standalone callback'));
            RelatedResource::$rows = [$record];
            RelatedResource::$standalone = [$standalone];
            RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(
                $local ? Table::make()->rowActions([$record])->standaloneActions([$standalone]) : fn ($table) => $table
            )];
            $this->page('/related/parents/0007/comments')->assertJsonPath('props.relation.actions', [])->assertJsonPath('props.table.rows.0.actions', []);
            foreach (['record', 'standalone'] as $kind) {
                $input = $this->invocation();
                $input['target'] = ['kind' => $kind, 'recordKey' => '00001'];
                $this->getJson($this->endpoint($kind).'/form?'.http_build_query($input))->assertNotFound();
                $this->post($this->endpoint($kind), $input)->assertNotFound();
            }
        }
        RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(fn ($table) => $table->bulkActions([RestoreAction::make()]))];
        $this->withoutExceptionHandling();
        $this->expectException(\InvalidArgumentException::class);
        $this->page('/related/parents/0007/comments');
    }
}
