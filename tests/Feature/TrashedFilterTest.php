<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Relations\BelongsTo as EloquentBelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Tests\DeletionTestCase;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\DeletionRecord;
use Laraloop\Tests\Fixtures\DeletionResource;
use Laraloop\Tests\Fixtures\Post;

class TrashedFilterTest extends DeletionTestCase
{
    private function listing(array $filters = [], string $registration = 'records')
    {
        return $this->page('/deletion/'.$registration.'?'.http_build_query(['filters' => json_encode($filters), 'sort' => 'title']));
    }

    public function test_states_keep_scope_other_criteria_and_native_default(): void
    {
        $this->deletionRecord('alpha-active');
        $this->deletionRecord('alpha-deleted', true);
        $this->deletionRecord('beta-active', false, ['status' => 'published']);
        $this->deletionRecord('removed-scope', false, ['status' => 'retired']);
        $this->deletionRecord('foreign', true, ['user_id' => 9]);
        $this->deletionRecord('global-hidden', true, ['is_featured' => true]);
        $this->deletionRecord('index-hidden', true, ['status' => 'hidden']);
        $this->listing()->assertJsonPath('props.table.pagination.total', 3);
        $this->listing([$this->stateFilter('active')])->assertJsonPath('props.table.pagination.total', 3);
        $this->listing([$this->stateFilter('trashed')])->assertJsonPath('props.table.pagination.total', 1)->assertJsonPath('props.table.rows.0.key', 'alpha-deleted')->assertJsonPath('props.table.rows.0.cells.comments_count.text', '0');
        $this->listing([$this->stateFilter('all')])->assertJsonPath('props.table.pagination.total', 4);
        $this->listing([], 'inclusive')->assertJsonPath('props.table.pagination.total', 5); // Explicit host withTrashed survives without a token.
        $this->listing([$this->stateFilter('active')], 'inclusive')->assertJsonPath('props.table.pagination.total', 3);
        $search = ['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'alpha']];
        $this->listing([$this->stateFilter('all'), $search])->assertJsonPath('props.table.pagination.total', 2);
        $status = ['field' => 'status', 'operator' => 'is', 'value' => ['type' => 'enum', 'value' => 'published']];
        $this->listing([$this->stateFilter('all'), $status])->assertJsonPath('props.table.pagination.total', 1)->assertJsonPath('props.table.rows.0.key', 'beta-active');
        $this->listing([$this->stateFilter('active'), $this->stateFilter('trashed')])->assertJsonPath('props.table.pagination.total', 0);
        $this->listing([$this->stateFilter('all'), $this->stateFilter('active')])->assertJsonPath('props.table.pagination.total', 3);
        $this->listing([$this->stateFilter('active'), $this->stateFilter('all')])->assertJsonPath('props.table.pagination.total', 3);
        $query = DeletionRecord::query()->whereNotNull('removed_at');
        TrashedFilter::make()->apply($query, 'active', 'is');
        $this->assertSame(0, $query->count()); // Explicit host WHERE is not removed.
    }

    public function test_invalid_criteria_are_rejected_before_dataset_sql_in_index_and_commands(): void
    {
        $this->deletionRecord('active');
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (str_contains($query->sql, '"posts"')) {
                $queries[] = $query->sql;
            }
        });
        foreach ([$this->stateFilter('forged'), [...$this->stateFilter('all'), 'operator' => 'is_not'], [...$this->stateFilter('all'), 'field' => 'removed_at']] as $filter) {
            $this->listing([$filter])->assertOk()->assertJsonPath('props.table', null);
            $input = $this->invocation('active');
            $input['origin']['query']['filters'] = json_encode([$filter]);
            $this->post('/deletion/records/_actions/delete', $input)->assertBadRequest();
        }
        $this->assertSame([], $queries);
    }

    public function test_belongs_to_lookup_keeps_its_native_soft_delete_scope_and_host_configuration(): void
    {
        $this->deletionRecord('active');
        $this->deletionRecord('deleted', true);
        $this->deletionRecord('hidden-from-index', false, ['status' => 'hidden']);
        $this->deletionRecord('foreign', false, ['user_id' => 9]);
        $child = new class extends Comment
        {
            public function post(): EloquentBelongsTo
            {
                return $this->belongsTo(DeletionRecord::class, 'parent_title', 'title');
            }
        };
        $panels = app(PanelRegistry::class);
        $request = Request::create('/deletion/comments/create');
        $request->setUserResolver(fn () => auth()->user());
        $context = new FormContext('create', $child, $request, $panels->get('tests:deletion'), $panels->resolveResource('tests:deletion', CommentResource::class));
        $field = BelongsTo::make('post')->resource(DeletionResource::class, 'default')->titleAttribute('title')->hasEntriesOnFocus();
        $this->assertSame(['active', 'hidden-from-index'], array_column($field->options($context, ''), 'id'));
        $field->resource(DeletionResource::class, 'inclusive');
        $this->assertSame(['active', 'deleted', 'hidden-from-index'], array_column($field->options($context, ''), 'id'));
    }

    public function test_filter_configuration_rejects_non_soft_models_and_semantic_overrides(): void
    {
        foreach ([fn () => TrashedFilter::make()->validateModel(new Post), fn () => TrashedFilter::make()->operators(['is_not']), fn () => TrashedFilter::make()->applyUsing(fn () => null)] as $invalid) {
            try {
                $invalid();
                $this->fail('Accepted incompatible filter');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $filter = TrashedFilter::make('state')->label('State');
        $this->assertSame('State', $filter->toData()['label']);
        $this->assertSame(['is'], $filter->getOperators());
        $this->assertSame('enum', $filter->toData()['operators'][0]['value']['type']);
    }
}
