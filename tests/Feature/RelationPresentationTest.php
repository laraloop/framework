<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laraloop\Details\Entries\BelongsToEntry;
use Laraloop\Details\Entries\BelongsToManyEntry;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Tables\Columns\BelongsToColumn;
use Laraloop\Tables\Columns\BelongsToManyColumn;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tables\Table;
use Laraloop\Tables\TableCells;
use Laraloop\Tests\Fixtures\RelationFieldsProvider;
use Laraloop\Tests\Fixtures\RelationFieldsTestCase;
use Laraloop\Tests\Fixtures\RelationTag;
use Laraloop\Tests\Fixtures\RelationTagResource;
use Laraloop\Tests\Fixtures\SpecialRelationColumn;

class RelationPresentationTest extends RelationFieldsTestCase
{
    private function reading(): ResourceReadContext
    {
        $c = $this->context();

        return new ResourceReadContext($c->panel, $c->resource, $c->request, 'table');
    }

    private function columns(): array
    {
        return [BelongsToColumn::make('author')->resource(RelationTagResource::class, 'target'), BelongsToManyColumn::make('tags')->resource(RelationTagResource::class, 'target')];
    }

    public function test_reading_keeps_scope_removal_eager_loading_and_counts_in_native_builders(): void
    {
        $this->tag('a');
        $post = $this->source(['author_code' => 'a']);
        $post->tags()->attach('a');
        RelationTag::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0=1'));
        RelationFieldsProvider::$targetQuery = fn ($q) => $q->withoutGlobalScope('hidden')->with('posts')->withCount('posts');
        RelationFieldsProvider::$title = function ($record) {
            $this->assertTrue($record->relationLoaded('posts'));
            $this->assertSame(1, $record->posts_count);

            return 'Configured '.$record->name;
        };
        $cells = TableCells::rows($this->columns(), [$post], $this->reading())[0]->cells;
        $this->assertSame('Configured Name a', $cells['author']['label']);
        $this->assertSame('Configured Name a', $cells['tags']['items'][0]['label']);
    }

    public function test_readings_distinguish_empty_unavailable_text_only_and_registered_link_without_form(): void
    {
        $this->tag('01');
        $this->tag('02', ['linkable' => false]);
        $this->tag('03', ['tenant' => 2]);
        $post = $this->source(['author_code' => '01']);
        $post->tags()->attach(['03', '02', '01']);
        $post->setRelation('tags', collect());
        $post->setRelation('author', null);
        $rows = TableCells::rows($this->columns(), [$post], $this->reading());
        $this->assertSame(['label' => 'Tag: Name 01', 'url' => '/relations/tags/route-01'], $rows[0]->cells['author']);
        $this->assertSame([['label' => 'Tag: Name 01', 'url' => '/relations/tags/route-01'], ['label' => 'Tag: Name 02', 'url' => null], ['label' => 'Record inaccessible', 'url' => null]], $rows[0]->cells['tags']['items']);
        $entry = BelongsToManyEntry::make('tags')->resource(RelationTagResource::class, 'target');
        $this->assertSame($rows[0]->cells['tags'], $entry->toData($post, $this->reading())->content);
        $empty = $this->source();
        $cells = TableCells::rows($this->columns(), [$empty], $this->reading())[0]->cells;
        $this->assertNull($cells['author']);
        $this->assertSame(['items' => []], $cells['tags']);
        $post->author_code = 'missing';
        $this->assertSame(['label' => 'Record inaccessible', 'url' => null], BelongsToEntry::make('author')->resource(RelationTagResource::class, 'target')->toData($post, $this->reading())->content);
    }

    public function test_view_any_denial_does_not_fetch_titles_and_never_hides_membership(): void
    {
        $this->tag('a');
        $post = $this->source(['author_code' => 'a']);
        $post->tags()->attach('a');
        $this->actingAs($this->user(['view_tags' => false]));
        DB::enableQueryLog();
        DB::flushQueryLog();
        $rows = TableCells::rows($this->columns(), [$post], $this->reading());
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertCount(1, $queries);
        $this->assertStringContainsString('relation_post_tag', $queries[0]['query']);
        $this->assertSame(['label' => 'Record inaccessible', 'url' => null], $rows[0]->cells['author']);
        $this->assertSame([['label' => 'Record inaccessible', 'url' => null]], $rows[0]->cells['tags']['items']);
    }

    public function test_page_query_cost_is_constant_and_generator_is_consumed_once(): void
    {
        $this->tag('a');
        $records = [];
        for ($i = 0; $i < 25; $i++) {
            $post = $this->source(['author_code' => 'a']);
            $post->tags()->attach('a');
            $records[] = $post;
        }
        $counts = [];
        foreach ([array_slice($records, 0, 1), $records] as $page) {
            $generator = (function () use ($page) {
                yield from $page;
            })();
            DB::enableQueryLog();
            DB::flushQueryLog();
            $rows = TableCells::rows($this->columns(), $generator, $this->reading());
            $counts[] = count(DB::getQueryLog());
            DB::disableQueryLog();
            $this->assertCount(count($page), $rows);
        }
        $this->assertSame([3, 3], $counts);
        $this->assertSame([], TableCells::rows($this->columns(), [], $this->reading()));
    }

    public function test_extension_inherits_preparation_and_zero_rows_still_require_context(): void
    {
        $this->tag('a');
        $post = $this->source();
        $post->tags()->attach('a');
        $column = SpecialRelationColumn::make('tags')->resource(RelationTagResource::class, 'target');
        $this->assertCount(1, TableCells::rows([$column], [$post], $this->reading())[0]->cells['tags']['items']);
        $this->expectException(InvalidArgumentException::class);
        Table::make()->columns([$column])->toData([], ['page' => 1, 'perPage' => 10, 'total' => 0]);
    }

    public function test_sort_is_rejected_but_ordinary_image_urls_work_without_resource_context(): void
    {
        $post = $this->source(['title' => 'https://example.test/image.png']);
        $this->assertSame('https://example.test/image.png', TableCells::rows([ImageColumn::make('title')], [$post])[0]->cells['title']['src']);
        $this->expectException(InvalidArgumentException::class);
        BelongsToColumn::make('author')->sortable();
    }
}
