<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Laraloop\Http\ResourceContext;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tests\Fixtures\Comment;
use Laraloop\Tests\Fixtures\CommentResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\RelationPost;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\TestCase;

class ResourceQueryConfigurationTest extends TestCase
{
    public function test_record_keeps_eager_loading_and_counts_on_the_configured_query(): void
    {
        $this->record(['title' => 'first-parent']);
        $parent = $this->record(['title' => 'parent-key']);
        Comment::create(['slug' => 'one', 'parent_title' => 'parent-key', 'tenant' => 1, 'body' => 'one']);
        $config = RelationResource::make()->query(fn ($query) => $query
            ->where(fn ($nested) => $nested->where('user_id', 1)->orWhere('status', 'published'))
            ->with('comments')->withCount('comments'));

        $record = app(ResourceContext::class)->record(Request::create('/'), $config, 'parent-key');

        $this->assertSame($parent->getKey(), $record->getKey());
        $this->assertTrue($record->relationLoaded('comments'));
        $this->assertSame(['one'], $record->getRelation('comments')->pluck('slug')->all());
        $this->assertSame(1, $record->getAttribute('comments_count'));
    }

    public function test_record_keeps_explicitly_removed_scopes_and_other_conditions(): void
    {
        $draft = $this->record();
        $foreign = $this->record(['user_id' => 2]);
        Post::addGlobalScope('published', fn ($query) => $query->where('status', 'published'));
        $this->assertSame(0, Post::query()->count());
        $config = PostResource::make()->query(fn ($query) => $query
            ->withoutGlobalScope('published')->where('user_id', 1));
        $context = app(ResourceContext::class);
        $request = Request::create('/');

        $record = $context->record($request, $config, (string) $draft->getRouteKey());
        $this->assertSame($draft->getKey(), $record->getKey());
        $this->expectException(ModelNotFoundException::class);
        $context->record($request, $config, (string) $foreign->getRouteKey());
    }

    public function test_relation_keeps_native_common_and_local_eloquent_customizations(): void
    {
        $this->record(['title' => 'parent-key']);
        $this->record(['title' => 'other-key']);
        foreach ([
            ['slug' => 'one'],
            ['slug' => 'foreign-parent', 'parent_title' => 'other-key'],
            ['slug' => 'foreign-tenant', 'tenant' => 2],
            ['slug' => 'native-excluded', 'body' => 'never'],
            ['slug' => 'local-excluded', 'approved' => true],
            ['slug' => 'scoped-out', 'body' => 'hidden'],
        ] as $attributes) {
            Comment::create(['parent_title' => 'parent-key', 'tenant' => 1, 'body' => 'ordinary', 'approved' => false, ...$attributes]);
        }
        Comment::addGlobalScope('approved', fn ($query) => $query->where('approved', true));
        Comment::addGlobalScope('tenant', fn ($query) => $query->where('tenant', 2));
        Comment::addGlobalScope('local', fn ($query) => $query->where('slug', 'unavailable'));
        Comment::addGlobalScope('visible', fn ($query) => $query->where('body', '!=', 'hidden'));
        $parent = RelationPost::where('title', 'parent-key')->firstOrFail();
        $config = CommentResource::make()->query(fn ($query) => $query
            ->withoutGlobalScope('tenant')->where('tenant', 1)
            ->with('post.comments')->withCount(['post as common_post_count']))
            ->indexQuery(fn ($query) => $query->whereRaw('0 = 1'));
        $definition = HasMany::make('unscopedComments')->resource(CommentResource::class)
            ->query(fn ($query) => $query->withoutGlobalScope('local')->where('approved', false)
                ->with('post.otherComments')->withCount(['post as local_post_count']));

        $records = app(RelationQuery::class)->resolve($definition, $parent, $config, Request::create('/'))->paginate(10);

        $this->assertSame(1, $records->total());
        $record = $records->items()[0];
        $this->assertSame('one', $record->getRouteKey());
        $this->assertTrue($record->relationLoaded('post'));
        $this->assertTrue($record->getRelation('post')->relationLoaded('comments'));
        $this->assertTrue($record->getRelation('post')->relationLoaded('otherComments'));
        $this->assertSame(1, $record->getAttribute('post_count'));
        $this->assertSame(1, $record->getAttribute('common_post_count'));
        $this->assertSame(1, $record->getAttribute('local_post_count'));
    }

    public function test_grouped_common_and_index_or_conditions_keep_other_constraints(): void
    {
        $own = $this->record(['title' => 'ordinary']);
        $this->record(['user_id' => 2, 'title' => 'public']);
        $request = Request::create('/');
        $config = PostResource::make()->query(fn ($query) => $query
            ->where(fn ($nested) => $nested->where('user_id', 1)->orWhere('title', 'public')))
            ->indexQuery(fn ($query) => $query->whereRaw('0 = 1'));
        $this->assertSame(0, $config->newQuery($request, index: true)->count());

        $config->query(fn ($query) => $query->where('user_id', 1))
            ->indexQuery(fn ($query) => $query->where(fn ($nested) => $nested
                ->where('title', 'ordinary')->orWhere('title', 'public')));
        $this->assertSame([$own->getKey()], $config->newQuery($request, index: true)->pluck('id')->all());
    }
}
