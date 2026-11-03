<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Laraloop\Relations\HasMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\DateTimeFilter;
use Laraloop\Tables\Filters\NumberFilter;
use Laraloop\Tables\Filters\Operator;
use Laraloop\Tables\Filters\TextFilter;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\TestCase;

class ResourceRelationQueryTest extends TestCase
{
    public function test_text_number_filters_keep_related_scope_authorization_and_invalid_queries_empty(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        foreach ([['slug' => 'match', 'body' => 'Keep'], ['slug' => 'excluded', 'body' => 'Drop'], ['slug' => 'other', 'body' => 'Keep', 'parent_title' => 'other'], ['slug' => 'foreign', 'body' => 'Keep', 'tenant' => 9], ['slug' => 'local', 'body' => 'Keep', 'approved' => false]] as $extra) {
            Comment::create(['parent_title' => 'parent-key', 'tenant' => 1, 'approved' => true, ...$extra]);
        }
        RelationResource::$definitions = [HasMany::make('comments')->resource(CommentResource::class, 'moderation')
            ->query(fn ($query) => $query->where('approved', true))
            ->table(fn (Table $table) => $table->filters([TextFilter::make('body')->operators([Operator::NOT_CONTAINS]), NumberFilter::make('id')->integer()->min(0)->operators([Operator::GREATER_THAN_OR_EQUAL])]))];
        $filters = [['field' => 'body', 'operator' => 'not_contains', 'value' => ['type' => 'string', 'value' => 'Drop']], ['field' => 'id', 'operator' => 'greater_than_or_equal', 'value' => ['type' => 'integer', 'value' => 0]]];
        $this->page($this->url($filters))->assertOk()->assertJsonPath('props.table.pagination.total', 1)->assertJsonPath('props.table.rows.0.key', 'match')->assertJsonPath('props.tableQuery.filters', $filters);
        foreach ([[-1, true], ['0', false]] as [$value, $representable]) {
            $filters[1]['value']['value'] = $value;
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->page($this->url($filters))->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false)->assertJsonPath('props.tableQuery.filters', $representable ? $filters : [])->assertJsonPath('props.tableQuery.errors.0.source', 'filters')->assertJsonPath('props.tableQuery.errors.0.condition', 1);
            $this->assertSame([], array_values(array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], 'from "comments"'))));
        }
        $this->actingAs($this->user(['view_comments' => false]));
        DB::flushQueryLog();
        $this->page($this->url($filters))->assertForbidden();
        $this->assertSame([], array_values(array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], 'from "comments"'))));
    }

    public function test_temporal_related_filter_keeps_scope_and_invalid_criteria_do_not_query_children(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        foreach ([['slug' => 'before', 'body' => '2026-11-03 09:07:44'], ['slug' => 'match', 'body' => '2026-11-03 09:07:45.123456'], ['slug' => 'after', 'body' => '2026-11-03 09:07:46'], ['slug' => 'other', 'body' => '2026-11-03 09:07:45', 'parent_title' => 'other'], ['slug' => 'foreign', 'body' => '2026-11-03 09:07:45', 'tenant' => 9]] as $attributes) {
            Comment::create(['parent_title' => 'parent-key', 'tenant' => 1, 'approved' => true, ...$attributes]);
        }
        RelationResource::$definitions = [HasMany::make('comments')->resource(CommentResource::class, 'moderation')->table(fn (Table $table) => $table->filters([
            DateTimeFilter::make('body')->timezone('Europe/Zurich'),
        ]))];
        $filter = ['field' => 'body', 'operator' => 'is', 'value' => ['type' => 'custom', 'value' => '"2026-11-03T10:07:45"']];
        $this->page($this->url([$filter]))->assertOk()->assertJsonPath('props.table.pagination.total', 1)->assertJsonPath('props.table.rows.0.key', 'match')->assertJsonPath('props.tableQuery.filters', [$filter]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $filter['value']['value'] = '"2026-03-29T02:30"';
        $this->page($this->url([$filter]))->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false);
        $this->assertSame([], array_values(array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "comments"'))));
    }

    public function test_related_table_keeps_the_common_column_sizing_metadata(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        RelationResource::$definitions = [HasMany::make('comments')->resource(CommentResource::class, 'moderation')->table(fn (Table $table) => $table->columns([
            TextColumn::make('body')->width(240)->minWidth(120),
            TextColumn::make('slug'),
        ]))];
        $this->page($this->url())->assertOk()->assertJsonPath('props.table.columns.0.width', 240)
            ->assertJsonPath('props.table.columns.0.minWidth', 120)
            ->assertJsonMissingPath('props.table.columns.1.width')->assertJsonMissingPath('props.table.columns.1.minWidth');
    }

    private function url(array $filters = [], array $query = []): string
    {
        return '/admin/relation-posts/parent-key/comments?'.http_build_query(['filters' => json_encode($filters), ...$query]);
    }

    public function test_full_criteria_intersect_native_common_local_queries_and_leave_index_independent(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        foreach (range(1, 32) as $n) {
            Comment::create(['slug' => sprintf('000%02d', $n), 'parent_title' => 'parent-key', 'tenant' => 1, 'body' => sprintf('Needle %02d', $n), 'approved' => true]);
        }
        foreach ([['parent_title' => 'other'], ['tenant' => 9], ['approved' => false], ['body' => 'scoped']] as $i => $extra) {
            Comment::create(['slug' => 'outside-'.$i, 'parent_title' => 'parent-key', 'tenant' => 1, 'body' => 'Needle', 'approved' => true, ...$extra]);
        }
        Comment::addGlobalScope('visible', fn ($q) => $q->where('body', '!=', 'scoped'));
        $filters = [['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Needle']], ['field' => 'approved', 'operator' => 'is', 'value' => ['type' => 'enum', 'value' => '1']]];
        $this->page($this->url($filters, ['sort' => '-body', 'per_page' => 25, 'page' => 2]))->assertOk()
            ->assertJsonPath('props.table.pagination.total', 32)->assertJsonCount(7, 'props.table.rows')
            ->assertJsonPath('props.table.rows.0.key', '00007')->assertJsonPath('props.tableQuery.filters', $filters)
            ->assertJsonPath('props.tableQuery.effectiveSort.direction', 'desc')->assertJsonCount(2, 'props.tableQuery.config.fields');
        $this->page('/admin/moderated-comments')->assertJsonPath('props.table.pagination.total', 0);
        RelationResource::$definitions = [HasMany::make('comments')->resource(CommentResource::class, 'moderation')->table(fn (Table $table) => $table->searchable([])->filters([])), HasMany::make('otherComments')->resource(CommentResource::class, 'moderation')];
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->page($this->url($filters))->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false);
        $this->assertCount(0, array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "comments"')));
        $this->page('/admin/relation-posts/parent-key/otherComments')->assertJsonCount(2, 'props.tableQuery.config.fields');
        $this->page($this->url())->assertJsonCount(0, 'props.tableQuery.config.fields')->assertJsonPath('props.tableQuery.valid', true);
    }

    public function test_invalid_parameters_never_read_or_count_child_rows(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        Comment::create(['slug' => 'second', 'parent_title' => 'parent-key', 'tenant' => 1, 'body' => 'B', 'approved' => true]);
        Comment::create(['slug' => 'first', 'parent_title' => 'parent-key', 'tenant' => 1, 'body' => 'A', 'approved' => true]);
        DB::flushQueryLog();
        DB::enableQueryLog();
        foreach (['filters=invalid', 'filters[]=x', 'sort=', 'sort=%20%20%20', 'sort=tenant', 'per_page=999', 'page=0'] as $query) {
            $this->page('/admin/relation-posts/parent-key/comments?'.$query)->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false);
        }
        $this->assertCount(0, array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "comments"')));
        $this->page($this->url())->assertOk()->assertJsonPath('props.tableQuery.valid', true)
            ->assertJsonPath('props.tableQuery.requestedSort', null)
            ->assertJsonPath('props.tableQuery.effectiveSort', ['key' => 'body', 'direction' => 'asc'])
            ->assertJsonPath('props.table.pagination.total', 2)->assertJsonPath('props.table.rows.0.key', 'first');
    }
}
