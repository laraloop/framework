<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Laraloop\Http\ResourceAccess;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\Fixtures\RelationFieldPost;
use Laraloop\Tests\Fixtures\RelationFieldsTestCase;
use Laraloop\Tests\Fixtures\RelationTag;
use Laraloop\Tests\Fixtures\RelationTagPolicy;
use Laraloop\Tests\Fixtures\User;

class RelationFieldAuthorizationTest extends RelationFieldsTestCase
{
    public function test_both_directions_receive_models_and_missing_methods_allow_but_missing_policies_deny(): void
    {
        $this->tag('a');
        $post = $this->source();
        $url = '/relations/posts/'.$post->id;
        $seen = [];
        Gate::before(function ($user, $ability, $arguments) use (&$seen) {
            if (str_starts_with($ability, 'attach')) {
                $seen[] = [$ability, $arguments];
            }
        });
        $this->patchJson($url, ['title' => 'Allowed', 'tags' => ['a']])->assertOk();
        $this->assertSame(['attachRelationTag', 'attachRelationFieldPost'], array_column($seen, 0));
        $this->assertInstanceOf(RelationFieldPost::class, $seen[0][1][0]);
        $this->assertInstanceOf(RelationTag::class, $seen[0][1][1]);
        $this->patchJson($url, ['title' => 'Clear', 'tags' => []])->assertOk();
        $gate = \Mockery::mock(\Illuminate\Contracts\Auth\Access\Gate::class);
        $gate->shouldReceive('getPolicyFor')->with($post)->andReturn(null);
        $this->assertTrue((new ResourceAccess($gate))->relationshipDecision('attach', $post, RelationTag::firstOrFail())->denied());
        Gate::policy(RelationTag::class, DenyAttachTarget::class);
        $this->patchJson($url, ['title' => 'No policy', 'tags' => ['a']])->assertUnprocessable();
        $this->assertSame('Clear', $post->fresh()->title);
    }

    public function test_explicit_denials_on_each_side_and_gate_hooks_leave_source_and_pivot_unchanged(): void
    {
        $this->tag('a');
        $post = $this->source();
        $url = '/relations/posts/'.$post->id;
        Gate::policy(RelationFieldPost::class, DenyAttachSource::class);
        $this->patchJson($url, ['title' => 'Denied', 'tags' => ['a']])->assertJsonValidationErrors(['tags' => 'Source closed']);
        Gate::policy(RelationFieldPost::class, PostPolicy::class);
        Gate::policy(RelationTag::class, DenyAttachTarget::class);
        $this->patchJson($url, ['title' => 'Denied', 'tags' => ['a']])->assertUnprocessable();
        Gate::policy(RelationTag::class, RelationTagPolicy::class);
        Gate::after(fn ($user, $ability, $result) => str_starts_with($ability, 'attach') ? false : null);
        $this->patchJson($url, ['title' => 'Denied', 'tags' => ['a']])->assertUnprocessable();
        $this->assertDatabaseCount('relation_post_tag', 0);
        $this->assertSame('Original', $post->fresh()->title);
    }

    public function test_unchanged_needs_no_attach_or_detach_and_removal_ignores_local_criteria_only(): void
    {
        $this->tag('a', ['active' => false]);
        $this->tag('hidden', ['tenant' => 2]);
        $post = $this->source();
        $post->tags()->attach(['a', 'hidden']);
        $url = '/relations/posts/'.$post->id;
        Gate::before(fn ($user, $ability) => str_starts_with($ability, 'attach') ? false : null);
        $this->patchJson($url, ['title' => 'Keep', 'tags' => ['a', 'hidden']])->assertOk();
        $this->patchJson($url, ['title' => 'Remove inactive', 'tags' => ['hidden']])->assertOk();
        $this->patchJson($url, ['title' => 'Remove hidden', 'tags' => []])->assertUnprocessable()->assertJsonValidationErrors('tags');
        $this->assertDatabaseHas('relation_post_tag', ['tag_code' => 'hidden']);
        $this->assertSame('Remove inactive', $post->fresh()->title);
    }

    public function test_detach_denials_on_both_sides_and_catalog_denial_cannot_be_bypassed(): void
    {
        $this->tag('a');
        $post = $this->source();
        $post->tags()->attach('a');
        $url = '/relations/posts/'.$post->id;
        foreach ([['detachRelationTag', 'Source detach denied'], ['detachRelationFieldPost', 'Target detach denied']] as [$ability,$message]) {
            Gate::define($ability, fn () => Response::deny($message));
            $this->patchJson($url, ['title' => 'Denied', 'tags' => []])->assertJsonValidationErrors(['tags' => $message]);
            Gate::define($ability, fn () => true);
        }
        $this->actingAs($this->user(['view_tags' => false]));
        $this->patchJson($url, ['title' => 'Keep', 'tags' => ['a']])->assertOk();
        $this->patchJson($url, ['title' => 'Clear', 'tags' => []])->assertUnprocessable();
        $this->assertDatabaseCount('relation_post_tag', 1);
    }

    public function test_unknown_and_out_of_scope_new_ids_roll_back_create_without_revealing_titles(): void
    {
        $this->tag('secret', ['name' => 'Private label', 'tenant' => 2]);
        foreach (['missing', 'secret'] as $id) {
            $response = $this->postJson('/relations/posts', ['title' => 'Rejected', 'tags' => [$id]])->assertUnprocessable()->assertJsonValidationErrors('tags');
            $this->assertStringNotContainsString('Private label', $response->getContent());
        }
        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('relation_post_tag', 0);
    }
}

class DenyAttachSource extends PostPolicy
{
    public function attachRelationTag(User $user, RelationFieldPost $post, RelationTag $tag): Response
    {
        return Response::deny('Source closed');
    }
}
class DenyAttachTarget extends RelationTagPolicy
{
    public function attachRelationFieldPost(User $user, RelationTag $tag, RelationFieldPost $post): ?bool
    {
        return null;
    }
}
