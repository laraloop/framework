<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Http\Request;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Filters\BooleanFilter;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\Defaults;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\TestCase;

class DefinitionsTest extends TestCase
{
    public function test_registrations_are_independent_and_callbacks_are_lazy(): void
    {
        $this->assertSame(0, TestPanel::$queryCalls);
        $a = PostResource::make();
        $b = PostResource::make('second');
        $a->routeSlug('changed')->query(fn ($q) => $q->where('user_id', 7));
        $this->assertSame('posts', $b->slug());
        $this->assertNotSame($a->key(), $b->key());
        $this->assertSame([], $b->newQuery(Request::create('/'))->getBindings());
        $this->assertSame([7], $a->newQuery(Request::create('/'))->getBindings());
    }

    public function test_fluent_query_replaces_default_without_replacing_index(): void
    {
        $config = (new Defaults(new PostResource))->indexQuery(fn ($q) => $q->where('title', 'Later'))->query(fn ($q) => $q->where('user_id', 2));
        $this->assertSame([2], $config->newQuery(Request::create('/'))->getBindings());
        $this->assertSame([2, 'Later'], $config->newQuery(Request::create('/'), true)->getBindings());
    }

    public function test_labels_are_resolved_in_request_locale(): void
    {
        $this->actingAs($this->user());
        $this->page('/admin/posts', ['X-Locale' => 'it'])->assertJsonPath('props.resource.label', 'Articoli')->assertJsonPath('props.panel.label', 'Amministrazione');
        $this->page('/admin/posts')->assertJsonPath('props.resource.label', 'Posts');
    }

    public function test_table_definitions_separate_sort_metadata_and_reject_filter_collisions(): void
    {
        $column = TextColumn::make('title')->sortable();
        $table = Table::make()->columns([$column])->searchable(['title']);
        $data = $table->toData([], ['page' => 1, 'perPage' => 20, 'total' => 0])->toArray();
        $this->assertTrue($data['columns'][0]['sortable']);
        $this->assertEquals((object) [], $data['columns'][0]['props']);
        $this->assertSame('__search', $table->searchConfig()['contentSearchFieldKey']);
        foreach ([['status', 'status'], ['__search']] as $keys) {
            try {
                $table->filters(array_map(fn ($key) => BooleanFilter::make($key), $keys));
                $this->fail('Expected a filter collision.');
            } catch (\InvalidArgumentException $exception) {
                $this->assertStringContainsString('filter key', $exception->getMessage());
            }
        }
    }

    public function test_duplicate_registrations_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(PanelRegistry::class)->register(TestPanel::make());
    }
}
