<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Laraloop\Relations\HasMany;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\Fixtures\RelationPost;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\TestCase;

class ResourceRelationsTest extends TestCase
{
    private function comment(string $slug, array $attributes = []): Comment
    {
        return Comment::create(['slug' => $slug, 'parent_title' => 'parent-key', 'tenant' => 1, 'body' => $slug, 'approved' => true, ...$attributes]);
    }

    public function test_intersection_pagination_route_keys_and_read_only_view_actions(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        $this->record(['title' => 'other-key']);
        foreach (range(1, 31) as $n) {
            $this->comment(sprintf('comment-%02d', $n));
        }
        Comment::addGlobalScope('visible', fn ($query) => $query->where('body', '!=', 'scoped-out'));
        $this->comment('scoped-out', ['body' => 'scoped-out']);
        $denied = $this->comment('no-detail', ['body' => 'hidden-link']);
        $this->comment('common', ['tenant' => 9, 'body' => 'common-or']);
        $this->comment('local', ['approved' => false, 'body' => 'local-or']);
        $this->comment('foreign-parent', ['parent_title' => 'other-key', 'body' => 'common-or']);
        $this->comment('foreign-tenant', ['tenant' => 9, 'body' => 'local-or']);
        $this->comment('unapproved', ['approved' => false, 'body' => 'common-or']);
        $props = $this->page('/admin/relation-posts/parent-key/comments?filters=invalid&search=anything&selection=all')->assertOk()->assertJsonPath('component', 'ResourceRelation')->json('props');
        $this->assertSame(34, $props['table']['pagination']['total']);
        $this->assertCount(10, $props['table']['rows']);
        $this->assertSame('comment-01', $props['table']['rows'][0]['key']);
        $this->assertSame('/admin/moderated-comments/comment-01', $props['table']['rows'][0]['actions'][0]['behavior']['url']);
        $this->assertSame('view', $props['table']['rows'][0]['actions'][0]['key']);
        $this->assertArrayNotHasKey('filters', $props['tableQuery']);
        $this->assertArrayNotHasKey('config', $props['tableQuery']);
        $this->assertSame('tests:comments:moderation', $props['relation']['resourceKey']);
        $this->assertSame('relation:comments', $props['recordNavigation']['activeKey']);
        $this->assertArrayNotHasKey('detail', $props);
        $this->assertSame(0, RelationResource::$detailCalls);
        $this->assertSame(1, RelationResource::$relationCalls);
        $this->assertSame(1, CommentResource::$tableCalls);
        $this->assertSame(0, CommentResource::$actionCalls);
        $this->assertSame(['/admin/relation-posts/parent-key', '/admin/relation-posts/parent-key/comments', '/admin/relation-posts/parent-key/otherComments'], array_column($props['recordNavigation']['items'], 'url'));
        $this->page('/admin/relation-posts/parent-key/comments?sort=-body&per_page=25&page=2')->assertJsonPath('props.table.pagination.page', 2)->assertJsonCount(9, 'props.table.rows')->assertJsonPath('props.tableQuery.effectiveSort.direction', 'desc');
        $last = $this->page('/admin/relation-posts/parent-key/comments?page=4')->assertOk()->json('props.table.rows');
        $this->assertSame([], collect($last)->firstWhere('key', (string) $denied->getRouteKey())['actions']);
        $this->page('/admin/moderated-comments/comment-01')->assertOk();
        $this->page('/admin/moderated-comments/no-detail')->assertForbidden();
        $this->page('/admin/moderated-comments/missing')->assertNotFound();
        $this->page('/admin/moderated-comments/foreign-tenant')->assertNotFound();
        $this->page('/admin/relation-posts/parent-key/otherComments')->assertJsonPath('props.table.pagination.total', 0)->assertJsonPath('props.table.pagination.perPage', 25);
        $this->page('/admin/comments')->assertJsonPath('props.table.pagination.perPage', 10);
        $this->page('/admin/relation-posts/parent-key/comments?page=99')->assertJsonCount(0, 'props.table.rows')->assertJsonPath('props.table.pagination.page', 99);
    }

    public function test_details_and_invalid_criteria_do_not_query_child_lists(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        DB::enableQueryLog();
        $this->page('/admin/relation-posts/parent-key')->assertOk()->assertJsonCount(3, 'props.detail.schema');
        $this->assertSame(0, CommentResource::$tableCalls);
        foreach (['sort=unknown', 'page=zero', 'per_page=99'] as $query) {
            $this->page('/admin/relation-posts/parent-key/comments?'.$query)->assertOk()->assertJsonPath('props.table', null)->assertJsonCount(3, 'props.recordNavigation.items')->assertJsonPath('props.relation.url', '/admin/relation-posts/parent-key/comments');
        }
        $this->assertCount(0, array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], '"comments"')));
        $this->assertSame(1, RelationResource::$detailCalls);
    }

    public function test_direct_access_rechecks_parent_and_child_boundaries(): void
    {
        $this->record(['title' => 'parent-key']);
        $this->record(['title' => 'foreign', 'user_id' => 2]);
        $this->actingAs($this->user());
        $this->page('/admin/relation-posts/foreign/comments')->assertNotFound();
        $this->page('/admin/relation-posts/missing/comments')->assertNotFound();
        $this->page('/admin/relation-posts/parent-key/undefined')->assertNotFound();
        $this->page('/admin/relation-posts/parent-key/edit')->assertOk()->assertJsonPath('component', 'ResourceForm');
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false], ['view_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->page('/admin/relation-posts/parent-key/comments')->assertForbidden();
        }
        $this->page('/admin/relation-posts/parent-key')->assertOk()->assertJsonCount(1, 'props.recordNavigation.items');
    }

    public function test_missing_child_policy_hides_tabs_and_denies_direct_access(): void
    {
        $this->record(['title' => 'parent-key']);
        $this->actingAs($this->user());
        $gate = new \Illuminate\Auth\Access\Gate(app(), fn () => auth()->user());
        $gate->guessPolicyNamesUsing(fn () => []);
        $gate->define('accessLaraloopPanel', fn () => true);
        $gate->policy(RelationPost::class, PostPolicy::class);
        Gate::swap($gate);
        $this->page('/admin/relation-posts/parent-key')->assertOk()->assertJsonCount(1, 'props.recordNavigation.items');
        $this->page('/admin/relation-posts/parent-key/comments')->assertForbidden();
    }

    public function test_wrong_relationship_or_model_is_a_configuration_error(): void
    {
        $this->actingAs($this->user());
        $this->record(['title' => 'parent-key']);
        $this->withoutExceptionHandling();
        foreach (['wrongType', 'wrongModel', 'missingMethod'] as $name) {
            RelationResource::$definitions = [HasMany::make($name)->resource(CommentResource::class, 'moderation')];
            try {
                $this->page('/admin/relation-posts/parent-key/'.$name);
                $this->fail('Expected configuration error.');
            } catch (\InvalidArgumentException $error) {
                $this->assertStringContainsString('must be an Eloquent HasMany', $error->getMessage());
            }
        }
    }
}
