<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\TestCase;

class ResourceSelectionTest extends TestCase
{
    private function selected(array $selection, array $parameters = [], string $route = 'action-published'): string
    {
        return '/admin/'.$route.'?'.http_build_query(['filters' => '[]', 'selection' => json_encode($selection), ...$parameters]);
    }

    public function test_explicit_selection_is_paginated_sorted_and_scoped_without_index_filters(): void
    {
        $this->actingAs($this->user());
        $ids = [];
        for ($i = 1; $i <= 28; $i++) {
            $ids[] = (string) $this->record(['title' => sprintf('Draft %02d', $i)])->id;
        }
        $foreign = $this->record(['user_id' => 2]);
        $selection = ['mode' => 'ids', 'ids' => [...$ids, $ids[0], (string) $foreign->id, 'missing']];
        $filters = [['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'No match']]];
        $response = $this->page($this->selected($selection, ['sort' => '-title', 'page' => 2, 'filters' => json_encode($filters)]));
        $response->assertOk()->assertJsonPath('props.table.pagination.total', 28)->assertJsonCount(3, 'props.table.rows')->assertJsonPath('props.table.rows.0.key', $ids[2])->assertJsonPath('props.tableQuery.filters', $filters)->assertJsonCount(30, 'props.selectionView.ids');
        $this->page($this->selected($selection, ['per_page' => 10, 'page' => 2, 'sort' => 'title']))->assertJsonCount(10, 'props.table.rows')->assertJsonPath('props.table.rows.0.key', $ids[10])->assertJsonPath('props.table.pagination.total', 28);
        $this->page($this->selected(['mode' => 'ids', 'ids' => []]))->assertJsonPath('props.table.pagination.total', 0)->assertJsonPath('props.selectionView', ['mode' => 'ids', 'ids' => []]);
        $this->page('/admin/actions')->assertJsonPath('props.selectionView', null);
        $this->actingAs($this->user(['view_posts' => false]));
        $this->page($this->selected($selection))->assertForbidden();
    }

    public function test_invalid_descriptors_or_criteria_never_select_records(): void
    {
        $this->actingAs($this->user());
        $this->record();
        foreach (['{', '[]', 'null', '{}', '{"mode":"ids"}', '{"mode":"ids","ids":[1]}', '{"mode":"ids","ids":[""]}', '{"mode":"ids","ids":{"a":"1"}}', '{"mode":"all","included":[],"excluded":null}', '{"mode":"all","excluded":[]}'] as $json) {
            TestPanel::$queryCalls = 0;
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->page('/admin/actions?'.http_build_query(['filters' => '[]', 'selection' => $json]))->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false)->assertJsonPath('props.tableQuery.errors.0.source', 'selection')->assertJsonPath('props.selectionView', null);
            $this->assertSame([], array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"posts"')));
            $this->assertSame(0, TestPanel::$queryCalls);
        }
        $selection = ['mode' => 'ids', 'ids' => ['1']];
        TestPanel::$queryCalls = 0;
        $this->page('/admin/actions?'.http_build_query(['selection' => json_encode($selection)]))->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false)->assertJsonPath('props.tableQuery.errors.0.source', 'filters');
        $this->assertSame(0, TestPanel::$queryCalls);
        foreach (['filters' => '{', 'sort' => 'user_id', 'per_page' => 20] as $name => $value) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->page($this->selected($selection, [$name => $value]))->assertOk()->assertJsonPath('props.table', null)->assertJsonPath('props.tableQuery.valid', false)->assertJsonPath('props.tableQuery.errors.0.source', $name);
            $this->assertSame([], array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"posts"')));
        }
    }

    public function test_global_union_uses_a_subquery_with_scope_deduplication_and_exclusion_precedence(): void
    {
        $this->actingAs($this->user());
        $matching = $this->record(['title' => 'Atlas published', 'status' => 'published']);
        $included = $this->record(['title' => 'Previous draft']);
        $excluded = $this->record(['title' => 'Atlas excluded', 'status' => 'published']);
        $foreign = $this->record(['title' => 'Atlas foreign', 'status' => 'published', 'user_id' => 2]);
        $this->record(['title' => 'Atlas outside Index']);
        $this->record(['title' => 'Outside search', 'status' => 'published']);
        $selection = ['mode' => 'all', 'included' => [(string) $included->id, (string) $matching->id, (string) $excluded->id, (string) $foreign->id, 'missing'], 'excluded' => [(string) $excluded->id]];
        $filters = json_encode([['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Atlas']]]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->page($this->selected($selection, ['filters' => $filters, 'sort' => 'title']))->assertOk()->assertJsonPath('props.table.pagination.total', 2);
        $this->assertSame([(string) $matching->id, (string) $included->id], array_column($response->json('props.table.rows'), 'key'));
        $queries = array_values(array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"posts"')));
        $this->assertCount(2, $queries); // Count + paginated rows; no preliminary enumeration of matching IDs.
        foreach ($queries as $query) {
            $this->assertStringContainsString('in (select "posts"."id"', $query['query']);
        }
        $routeSelection = ['mode' => 'all', 'included' => ['Previous draft'], 'excluded' => ['Atlas published', 'Atlas excluded']];
        $this->page($this->selected($routeSelection, ['filters' => $filters], 'route-actions'))->assertJsonPath('props.table.pagination.total', 2);
        $this->page($this->selected(['mode' => 'ids', 'ids' => ['Previous draft']], [], 'route-actions'))->assertJsonPath('props.table.rows.0.key', 'Previous draft');
    }
}
