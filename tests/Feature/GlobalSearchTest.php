<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Laraloop\Http\AuthorizePanel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\GlobalSearchProvider;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\SearchPolicy;
use Laraloop\Tests\Fixtures\SearchPost;
use Laraloop\Tests\Fixtures\SearchResource;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), GlobalSearchProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        SearchResource::$limit = 3;
        SearchResource::$withTrashed = false;
        SearchResource::$presented = SearchPolicy::$checked = [];
        Schema::table('posts', function (Blueprint $t) {
            $t->string('slug')->nullable();
            $t->softDeletes();
        });
    }

    public function test_common_query_native_builder_order_and_registration_identity(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'Draft search', 'slug' => 'unique-needle']);
        $this->record(['title' => 'Hidden search', 'status' => 'hidden', 'is_featured' => true]);
        $this->record(['title' => 'Published search', 'status' => 'published']);
        $this->record(['title' => 'Foreign search', 'user_id' => 2]);
        Comment::create(['slug' => 'comment', 'tenant' => 1, 'parent_title' => 'Hidden search', 'body' => 'Loaded']);
        $response = $this->getJson('/search/_search?q=search&sort=invalid&filters=invalid&per_page=1')->assertOk();
        $items = $response->json('items');
        $this->assertSame(['Title: Hidden search', 'Title: Draft search', 'Title: Published search', 'Title: Draft search'], array_column($items, 'label'));
        $this->assertSame(['Posts (posts)', 'Posts (posts)', 'Posts (posts)', 'Posts (drafts)'], array_column(array_column($items, 'auxiliaryData'), 'group'));
        $this->assertSame('Loaded:1', $items[0]['auxiliaryData']['description']);
        $this->assertSame('app:posts', $items[0]['auxiliaryData']['icon']);
        $this->assertSame('/search/posts/Hidden%20search', $items[0]['id']);
        $this->assertSame('/search/drafts/Draft%20search', $items[3]['id']);
        $this->getJson('/search/_search?q=needle')->assertJsonCount(2, 'items')->assertJsonPath('items.0.label', 'Title: Draft search');
        $this->page('/search/posts/Draft%20search')->assertOk();
        $this->actingAs($this->user(['id' => 2]));
        $this->getJson('/other-search/_search?q=search')->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', '/other-search/posts/Foreign%20search');
        $this->getJson('/search/_search?q=search')->assertJsonCount(2, 'items')->assertJsonPath('items.0.label', 'Title: Foreign search');
    }

    public function test_global_scope_order_precedes_the_final_key_and_is_applied_once_per_registration(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'Search A', 'status' => 'published', 'is_featured' => true]);
        $this->record(['title' => 'Search Z', 'status' => 'hidden', 'is_featured' => true]);
        $this->record(['title' => 'Search ZZ', 'status' => 'published']);
        Comment::create(['slug' => 'scope-order', 'tenant' => 1, 'parent_title' => 'Search Z', 'body' => 'Loaded']);
        SearchResource::$limit = 1;
        $applications = 0;
        SearchPost::addGlobalScope('title_order', function (Builder $query) use (&$applications): void {
            $applications++;
            $query->orderByDesc('title');
        });
        DB::enableQueryLog();

        $this->getJson('/search/_search?q=search')->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.label', 'Title: Search Z')
            ->assertJsonPath('items.0.auxiliaryData.description', 'Loaded:1');

        $this->assertSame(2, $applications);
        $this->assertSame(['Search Z'], SearchPolicy::$checked);
        $queries = array_values(array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "posts"')));
        $this->assertCount(2, $queries);
        foreach ($queries as $query) {
            $this->assertStringContainsString('order by "is_featured" desc, "title" desc, "posts"."id" asc limit 1', $query['query']);
        }
        // Eager loading must survive; the formatter must not fall back to a lazy relation read.
        $this->assertCount(1, array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], '"comments"."parent_title" in')));
    }

    public function test_limit_precedes_view_and_denied_candidates_are_never_presented_or_replaced(): void
    {
        foreach (['Denied search', 'Allowed search', 'Later search'] as $title) {
            $this->record(['title' => $title, 'status' => 'published']);
        }
        SearchResource::$limit = 2;
        $this->actingAs($this->user());
        DB::enableQueryLog();
        $this->getJson('/search/_search?q=search')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.label', 'Title: Allowed search');
        $this->assertSame(['Denied search', 'Allowed search'], SearchPolicy::$checked);
        $this->assertSame(['Allowed search'], SearchResource::$presented);
        $queries = array_values(array_filter(DB::getQueryLog(), fn ($q) => str_contains($q['query'], 'from "posts"')));
        $this->assertCount(2, $queries);
        foreach ($queries as $query) {
            $this->assertStringContainsString('limit 2', $query['query']);
        }
    }

    public function test_literal_wildcards_and_grouped_or_preserve_the_common_scope(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => "Literal %_! and quote'"]);
        $this->record(['title' => 'Literal anything']);
        $this->record(['title' => 'Other owner', 'slug' => '%_!', 'user_id' => 2]);
        $this->getJson('/search/_search?'.http_build_query(['q' => '%_!']))->assertJsonCount(2, 'items')->assertJsonPath('items.0.label', "Title: Literal %_! and quote'");
        $this->getJson('/search/_search?'.http_build_query(['q' => "quote'"]))->assertJsonCount(2, 'items');
    }

    public function test_guest_panel_resource_and_record_denials_apply_on_direct_requests(): void
    {
        $this->record(['title' => 'Search']);
        $this->getJson('/search/_search?q=search')->assertUnauthorized();
        $this->actingAs($this->user(['panel' => false]))->getJson('/search/_search?q=search')->assertForbidden();
        $this->actingAs($this->user(['view_posts' => false]));
        DB::enableQueryLog();
        $this->getJson('/search/_search?q=search')->assertOk()->assertExactJson(['items' => []]);
        $this->assertSame([], DB::getQueryLog());
        $this->actingAs($this->user(['read_posts' => false]))->getJson('/search/_search?q=search')->assertExactJson(['items' => []]);
        $this->assertSame([], SearchResource::$presented);
        Gate::policy(SearchPost::class, (new class {})::class);
        $this->getJson('/search/_search?q=search')->assertExactJson(['items' => []]);
        Gate::policy(SearchPost::class, (new class
        {
            public function view(): bool
            {
                return true;
            }
        })::class);
        $this->getJson('/search/_search?q=search')->assertJsonCount(2, 'items');
    }

    public function test_empty_short_invalid_and_disabled_searches_do_not_read_records(): void
    {
        $this->actingAs($this->user());
        DB::enableQueryLog();
        foreach (['', '?q=', '?q=%20%20', '?q=x', '?q=%20x%20'] as $query) {
            $this->getJson('/search/_search'.$query)->assertExactJson(['items' => []]);
        }
        $this->getJson('/admin/_search?q=post')->assertExactJson(['items' => []]);
        foreach (['q[]=text', 'q='.str_repeat('x', 501)] as $query) {
            $this->getJson('/search/_search?'.$query)->assertUnprocessable()->assertJsonValidationErrors('q');
        }
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_soft_deletes_follow_common_query(): void
    {
        $post = $this->record(['title' => 'Search trashed']);
        SearchPost::findOrFail($post->id)->delete();
        $this->actingAs($this->user())->getJson('/search/_search?q=trashed')->assertExactJson(['items' => []]);
        SearchResource::$withTrashed = true;
        $this->getJson('/search/_search?q=trashed')->assertJsonCount(2, 'items');
        $this->page('/search/posts/Search%20trashed')->assertOk();
    }

    public function test_props_are_capabilities_and_existing_pages_without_initial_record_queries(): void
    {
        $this->actingAs($this->user());
        DB::enableQueryLog();
        $this->page('/search/dashboard')->assertOk()->assertJsonPath('props.panel.search.recordsUrl', '/search/_search')
            ->assertJsonPath('props.panel.search.minQueryLength', 2)->assertJsonCount(2, 'props.panel.navigation')->assertJsonCount(3, 'props.panel.navigation.1.items')
            ->assertJsonPath('props.panel.navigation.1.items.2.url', '/search/page-only')->assertJsonPath('props.panel.account.url', '/search/account')
            ->assertJsonMissingPath('props.panel.search.items');
        $this->assertSame([], DB::getQueryLog());
        $this->page('/admin/posts')->assertJsonPath('props.panel.search.recordsUrl', null)->assertJsonPath('props.panel.account', null);
        $this->actingAs($this->user(['view_posts' => false]))->page('/search/dashboard')
            ->assertJsonCount(1, 'props.panel.navigation')->assertJsonPath('props.panel.search.recordsUrl', null);
    }

    public function test_page_group_collision_route_cache_and_reserved_slug(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'Search']);
        Lang::addLines(['ui.@laraloop.search.pages' => 'Posts'], 'en', 'laraloop');
        $this->record(['title' => 'Search other', 'user_id' => 2]);
        $this->actingAs($this->user(['id' => 2]))->getJson('/other-search/_search?q=search')->assertOk()->assertJsonPath('items.0.auxiliaryData.group', 'Posts (posts)');
        $route = app('router')->getRoutes()->getByName('laraloop.tests:search.search.index');
        $this->assertContains(AuthorizePanel::class, $route->middleware());
        $route->prepareForSerialization();
        $this->assertSame($route->defaults, unserialize(serialize($route))->defaults);
        $this->expectException(\InvalidArgumentException::class);
        (new PanelRegistry)->register(new class extends TestPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('_search')];
            }
        });
    }
}
