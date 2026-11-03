<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\NumberFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\SelectFilter;
use Laraloop\Tables\Filters\TextFilter;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\TestCase;

class TableQueryTest extends TestCase
{
    public function test_text_numeric_conditions_intersect_search_and_existing_filters(): void
    {
        $a = $this->record(['title' => 'Alpha', 'creation_note' => 'Needle', 'status' => 'published']);
        $b = $this->record(['title' => 'Alphabet', 'creation_note' => 'Needle', 'status' => 'published']);
        $this->record(['title' => 'Other', 'creation_note' => 'Needle', 'status' => 'published']);
        $this->record(['title' => 'Alpha', 'creation_note' => 'Different', 'status' => 'published']);
        $this->record(['title' => 'Alpha', 'creation_note' => 'Needle', 'status' => 'draft']);
        $this->record(['title' => 'Alpha', 'creation_note' => 'Needle', 'status' => 'published', 'user_id' => 2]);
        $table = Table::make()->searchable(['title', 'creation_note'])->filters([
            TextFilter::make('title'),
            NumberFilter::make('id')->integer()->min(0)->operators([Operator::GREATER_THAN_OR_EQUAL, Operator::LESS_THAN_OR_EQUAL]),
            SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
        ]);
        $conditions = [$this->condition('__search', Operator::CONTAINS, 'Needle', 'string'), $this->condition('title', Operator::CONTAINS, 'Alpha', 'string'), $this->condition('status', Operator::IS, 'published'), $this->condition('id', Operator::GREATER_THAN_OR_EQUAL, $a->id, 'integer'), $this->condition('id', Operator::LESS_THAN_OR_EQUAL, $b->id, 'integer')];
        $criteria = new TableQuery($table, ['filters' => json_encode($conditions)]);
        $this->assertTrue($criteria->data->valid());
        $query = Post::query()->where('user_id', 1);
        $criteria->apply($query);
        $this->assertSame([$a->id, $b->id], $query->pluck('id')->all());
        $conditions[3]['value']['value'] = $b->id + 1;
        $criteria = new TableQuery($table, ['filters' => json_encode($conditions)]);
        $this->assertTrue($criteria->data->valid());
        $query = Post::query()->where('user_id', 1);
        $criteria->apply($query);
        $this->assertSame([], $query->pluck('id')->all());
    }

    public function test_numeric_constraints_preserve_tokens_but_bad_shapes_and_operators_require_reset(): void
    {
        $table = Table::make()->filters([NumberFilter::make('amount')->integer()->min(0)->max(5)]);
        foreach ([[-1, true], [6, true], [1.5, true], [9007199254740992, true], ['1', false], [false, false], [null, false], [[], false]] as [$value, $representable]) {
            $condition = $this->condition('amount', Operator::IS, $value, 'integer');
            $criteria = new TableQuery($table, ['filters' => json_encode([$condition])]);
            $this->assertFalse($criteria->data->valid());
            $this->assertSame($representable ? [$condition] : [], $criteria->data->filters);
            $this->assertSame('filters', $criteria->data->errors[0]['source']);
            $this->assertSame(0, $criteria->data->errors[0]['condition']);
            try {
                $criteria->apply(Post::query());
                $this->fail('Invalid criteria applied');
            } catch (\LogicException $error) {
                $this->assertSame('Cannot apply invalid table criteria.', $error->getMessage());
            }
        }
        foreach ([Operator::GREATER_THAN, Operator::BETWEEN, 'SQL'] as $operator) {
            $criteria = new TableQuery($table, ['filters' => json_encode([$this->condition('amount', $operator, 1, 'integer')])]);
            $this->assertFalse($criteria->data->valid());
            $this->assertSame([], $criteria->data->filters);
        }
    }

    private function condition(string $field, string $operator, mixed $value = null, string $type = 'enum'): array
    {
        return ['field' => $field, 'operator' => $operator, 'value' => ['type' => $type, ...($type === 'empty' ? [] : ['value' => $value])]];
    }

    private function url(array $conditions = [], array $params = []): string
    {
        return '/admin/query?'.http_build_query(['filters' => json_encode($conditions), ...$params]);
    }

    public function test_quick_filter_metadata_does_not_change_query_semantics(): void
    {
        $filter = SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published'])->operators([Operator::IS_ONE_OF, Operator::IS_NOT]);
        $table = Table::make()->filters([$filter]);
        $conditions = [$this->condition('status', Operator::IS_ONE_OF, ['draft'], 'enum_list')];
        $plain = new TableQuery($table, ['filters' => json_encode($conditions)]);
        $filter->quickFilter();
        $quick = new TableQuery($table, ['filters' => json_encode($conditions)]);
        $this->assertSame($plain->data->filters, $quick->data->filters);
        $this->assertSame($plain->data->valid(), $quick->data->valid());
        $this->assertTrue($quick->data->toArray()['config']['fields'][0]['quickFilter']);
        $this->assertSame(Operator::IS_ONE_OF, $quick->data->config['fields'][0]['defaultOperator']);
    }

    public function test_unknown_selection_parameter_does_not_change_index_scope_or_filters(): void
    {
        $this->actingAs($this->user());
        $match = $this->record(['status' => 'published']);
        $draft = $this->record();
        $this->record(['status' => 'published', 'user_id' => 2]);
        foreach (['{', json_encode(['mode' => 'ids', 'ids' => [(string) $draft->id]])] as $selection) {
            $this->page('/admin/action-published?'.http_build_query(['selection' => $selection]))
                ->assertOk()->assertJsonPath('props.table.pagination.total', 1)
                ->assertJsonPath('props.table.rows.0.key', (string) $match->id)
                ->assertJsonMissingPath('props.selectionView');
            $this->page($this->url([$this->condition('status', Operator::IS, 'published')], ['selection' => $selection]))
                ->assertJsonPath('props.table.pagination.total', 1)->assertJsonMissingPath('props.selectionView');
        }
    }

    public function test_errors_keep_their_parameter_source_including_unrepresentable_filters(): void
    {
        $criteria = new TableQuery(Table::make(), ['filters' => '{', 'sort' => 'unknown', 'page' => 0, 'per_page' => 13]);
        $this->assertSame(['per_page', 'page', 'sort', 'filters'], array_column($criteria->data->toArray()['errors'], 'source'));
        $this->assertSame([null, null, null, null], array_column($criteria->data->errors, 'condition'));
    }

    public function test_page_size_is_validated_before_reading_and_controls_page_offset(): void
    {
        $this->actingAs($this->user());
        for ($i = 1; $i <= 31; $i++) {
            $this->record(['title' => sprintf('Post %02d', $i)]);
        }
        $this->record(['user_id' => 2]);
        $this->page($this->url())->assertJsonPath('props.table.pagination.perPage', 25)->assertJsonPath('props.tableQuery.requestedPerPage', null)->assertJsonCount(25, 'props.table.rows');
        foreach ([10, 25, 50, 100] as $size) {
            $this->page($this->url([], ['per_page' => $size, 'page' => 2, 'sort' => 'title']))
                ->assertJsonPath('props.tableQuery.requestedPerPage', $size)
                ->assertJsonPath('props.table.pagination', ['page' => 2, 'perPage' => $size, 'total' => 31, 'pageSizeOptions' => [10, 25, 50, 100]])
                ->assertJsonCount(max(0, min($size, 31 - $size)), 'props.table.rows');
        }
        $this->page($this->url([], ['per_page' => 10, 'page' => 2, 'sort' => 'title']))->assertJsonPath('props.table.rows.0.cells.title.text', 'Post 11');
        foreach (['', '10.5', 'no', 0, -10, 20, ['10'], (string) PHP_INT_MAX] as $invalid) {
            TestPanel::$queryCalls = 0;
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->page($this->url([], ['per_page' => $invalid]))->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false)->assertJsonPath('props.tableQuery.requestedPerPage', null)->assertJsonPath('props.tableQuery.errors.0.source', 'per_page');
            $this->assertSame(0, TestPanel::$queryCalls);
            $this->assertSame([], array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"posts"')));
        }
        $this->page($this->url([], ['per_page' => 50, 'sort' => 'invalid']))->assertJsonPath('props.tableQuery.requestedPerPage', 50)->assertJsonPath('props.table', null);
        $table = Table::make()->pagination(30, [10, 30, 60]);
        $this->assertSame(30, (new TableQuery($table, []))->perPage);
        $this->assertSame(60, (new TableQuery($table, ['per_page' => '60']))->perPage);
        $this->assertFalse((new TableQuery($table, ['per_page' => 25]))->data->valid());
        $limit = intdiv(PHP_INT_MAX, 60);
        $this->assertTrue((new TableQuery($table, ['per_page' => 60, 'page' => $limit]))->data->valid());
        $this->assertFalse((new TableQuery($table, ['per_page' => 60, 'page' => $limit + 1]))->data->valid());
    }

    public function test_search_conjunction_repeated_conditions_callback_and_scope(): void
    {
        $this->actingAs($this->user());
        $a = $this->record(['title' => 'Exact phrase', 'status' => 'published', 'is_featured' => false]);
        $b = $this->record(['title' => 'Other', 'creation_note' => 'Exact phrase', 'status' => 'published', 'is_featured' => false]);
        $this->record(['title' => 'Exact phrase', 'status' => 'draft', 'is_featured' => true]);
        $foreign = $this->record(['user_id' => 2, 'title' => 'Exact phrase', 'status' => 'published']);
        $conditions = [$this->condition('__search', Operator::CONTAINS, 'Exact phrase', 'string'), $this->condition('status', Operator::IS_NOT, 'draft'), $this->condition('is_featured', Operator::IS, '0')];
        $response = $this->page($this->url($conditions, ['sort' => 'title']));
        $response->assertOk()->assertJsonPath('props.table.pagination.total', 2)->assertJsonPath('props.table.rows.0.key', (string) $a->id)->assertJsonPath('props.table.rows.1.key', (string) $b->id);
        $this->page($this->url([...$conditions, $this->condition('status', Operator::IS, 'draft')]))->assertJsonPath('props.table.pagination.total', 0)->assertJsonPath('props.tableQuery.valid', true);
        $this->page($this->url([$this->condition('special', Operator::IS, '1')]))->assertJsonPath('props.table.pagination.total', 3);
        $this->page('/admin/query/'.$foreign->id)->assertNotFound();
        $this->page('/admin/query/'.$a->id.'?filters=invalid')->assertOk();
        $this->page('/admin/query/'.$b->id.'/edit?filters=invalid')->assertOk();
        $this->page('/admin/posts')->assertJsonPath('props.tableQuery.filters', [])->assertJsonCount(0, 'props.tableQuery.config.fields');
        $this->record(['title' => 'Literal %_']);
        $this->page($this->url([$this->condition('__search', Operator::CONTAINS, '%_', 'string')]))->assertJsonPath('props.table.pagination.total', 1);
    }

    public function test_sql_negations_nulls_and_inclusive_date_boundaries(): void
    {
        $this->actingAs($this->user());
        foreach ([null, '2026-10-19', '2026-10-20', '2026-10-22', '2026-10-23'] as $i => $date) {
            $this->record(['published_on' => $date, 'creation_note' => $i === 0 ? null : ($i === 1 ? 'note' : 'other')]);
        }
        $range = ['start' => ['type' => 'ABSOLUTE', 'unixSeconds' => strtotime('2026-10-20 UTC')], 'end' => ['type' => 'ABSOLUTE', 'unixSeconds' => strtotime('2026-10-22 UTC')]];
        foreach ([[Operator::BETWEEN, 2], [Operator::NOT_BETWEEN, 2]] as [$operator, $total]) {
            $this->page($this->url([$this->condition('published_on', $operator, $range, 'date_range')]))->assertJsonPath('props.table.pagination.total', $total);
        }
        $range['start'] = $range['end'];
        $this->page($this->url([$this->condition('published_on', Operator::BETWEEN, $range, 'date_range')]))->assertJsonPath('props.table.pagination.total', 1);
        foreach ([Operator::IS_NOT => 'note', Operator::IS_NOT_ONE_OF => ['note'], Operator::IS_ONE_OF => ['note']] as $operator => $value) {
            $this->page($this->url([$this->condition('creation_note', $operator, $value, is_array($value) ? 'enum_list' : 'enum')]))->assertJsonPath('props.table.pagination.total', $operator === Operator::IS_ONE_OF ? 1 : 3);
        }
        foreach ([Operator::IS_NULL => 1, Operator::IS_NOT_NULL => 4] as $operator => $total) {
            $this->page($this->url([$this->condition('published_on', $operator, type: 'empty')]))->assertJsonPath('props.table.pagination.total', $total);
        }
    }

    public function test_sort_precedes_pagination_replaces_prior_order_and_ties_use_primary_key(): void
    {
        $this->actingAs($this->user());
        for ($i = 0; $i < 28; $i++) {
            $this->record(['title' => 'Same']);
        }
        $last = $this->record(['title' => 'A first']);
        $this->page($this->url([], ['sort' => 'title']))->assertJsonPath('props.table.rows.0.key', (string) $last->id)->assertJsonPath('props.table.rows.1.key', '1')->assertJsonPath('props.tableQuery.effectiveSort', ['key' => 'title', 'direction' => 'asc']);
        $this->page($this->url([], ['sort' => 'title', 'page' => 2]))->assertJsonCount(4, 'props.table.rows')->assertJsonPath('props.table.rows.0.key', '25');
        $this->page($this->url())->assertJsonPath('props.table.rows.0.key', '1')->assertJsonPath('props.tableQuery.requestedSort', null)->assertJsonPath('props.tableQuery.effectiveSort.direction', 'desc');
    }

    public function test_default_sort_metadata_for_hidden_and_non_interactive_attributes(): void
    {
        $table = Table::make()->columns([TextColumn::make('title')]);
        $criteria = new TableQuery($table, Request::create('/'));
        $query = Post::query();
        $criteria->apply($query);
        $this->assertSame(['key' => null, 'direction' => 'asc'], $criteria->data->effectiveSort);
        $this->assertCount(1, $query->getQuery()->orders);
        $table->defaultSort('title', 'desc');
        $criteria = new TableQuery($table, Request::create('/'));
        $criteria->apply(Post::query());
        $this->assertSame(['key' => 'title', 'direction' => 'desc'], $criteria->data->effectiveSort);
        $this->assertNull($criteria->data->requestedSort);
    }

    public function test_native_shapes_keep_correctable_values_separate_from_unrenderable_tokens(): void
    {
        $this->actingAs($this->user());
        $day = strtotime('2026-10-22 UTC');
        $range = fn ($start) => ['start' => ['type' => 'ABSOLUTE', 'unixSeconds' => $start], 'end' => ['type' => 'ABSOLUTE', 'unixSeconds' => $day]];
        foreach ([
            [$this->condition('status', Operator::IS_ONE_OF, [], 'enum_list'), true],
            [$this->condition('status', Operator::IS_ONE_OF, [1], 'enum_list'), false],
            [$this->condition('published_on', Operator::BETWEEN, $range($day + 1), 'date_range'), true],
            [$this->condition('published_on', Operator::BETWEEN, $range((string) $day), 'date_range'), false],
            [$this->condition('published_on', Operator::BETWEEN, ['start' => ['type' => 'NOW']], 'date_range'), false],
        ] as [$condition, $representable]) {
            $this->page($this->url([$condition]))->assertJsonPath('props.table', null)
                ->assertJsonPath('props.tableQuery.valid', false)
                ->assertJsonPath('props.tableQuery.filters', $representable ? [$condition] : []);
        }
        $custom = new class('status') extends SelectFilter
        {
            protected function supportedOperators(): array
            {
                return ['matches'];
            }

            protected function defaultOperator(): string
            {
                return 'matches';
            }

            protected function valueDefinition(string $operator): array
            {
                return ['type' => 'custom', 'renderer' => 'test:select', 'props' => []];
            }
        };
        $table = Table::make()->columns([TextColumn::make('title')])->filters([$custom->options(['draft' => 'Draft'])->operators(['matches'])]);
        foreach ([['"draft"', true], ['"unknown"', false], ['{', false]] as [$value, $valid]) {
            $condition = $this->condition('status', 'matches', $value, 'custom');
            $criteria = new TableQuery($table, ['filters' => json_encode([$condition])]);
            $this->assertSame($valid, $criteria->data->valid());
            $this->assertSame([$condition], $criteria->data->filters);
        }
    }

    public function test_invalid_criteria_never_build_or_select_the_list_and_remain_recoverable(): void
    {
        $this->actingAs($this->user());
        $this->record();
        $cases = [
            ['filters' => ''], ['filters' => '{'], ['filters' => '{}'], ['filters' => ['bad']],
            ['filters' => '[{}]'],
            ['filters' => '[{"field":"published_on","operator":"between","value":{"type":"date_range","value":{"start":{"type":"ABSOLUTE","unixSeconds":1e400},"end":{"type":"ABSOLUTE","unixSeconds":1e400}}}}]'],
            ['page' => (string) PHP_INT_MAX], ['filters' => json_encode([$this->condition('user_id', Operator::IS, '2')])],
            ['filters' => json_encode([$this->condition('status', 'SQL', 'draft')])],
            ['filters' => json_encode([$this->condition('status', Operator::IS, 'draft', 'string')])],
            ['filters' => json_encode([$this->condition('status', Operator::IS, 'invalid')])],
            ['sort' => ''], ['sort' => '   '], ['page' => ''], ['sort' => 'status'], ['sort' => 'title desc'], ['sort' => ['title']], ['page' => 0], ['page' => 'bad'], ['page' => [1]],
        ];
        foreach ($cases as $params) {
            TestPanel::$queryCalls = 0;
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->page('/admin/query?'.http_build_query($params))->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false)->assertJsonPath('props.tableQuery.effectiveSort', null);
            $this->assertSame(0, TestPanel::$queryCalls, json_encode($params));
            $this->assertSame([], array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"posts"')));
        }
        $condition = [...$this->condition('status', Operator::IS, 'invalid'), 'isReadOnly' => true];
        $this->page($this->url([$condition]))->assertJsonPath('props.tableQuery.filters.0.value.value', 'invalid')->assertJsonMissingPath('props.tableQuery.filters.0.isReadOnly')->assertJsonPath('props.tableQuery.errors.0.condition', 0);
        $this->get('/admin/query?filters=invalid')->assertOk()->assertSee('ResourceIndex');
        $this->actingAs($this->user(['view_posts' => false]));
        TestPanel::$queryCalls = 0;
        $this->page($this->url([$this->condition('status', Operator::IS, 'published')]))->assertForbidden();
        $this->assertSame(0, TestPanel::$queryCalls);
    }
}
