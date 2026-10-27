<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Laraloop\Http\ResourceAccess;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\TestCase;

class ActionAuthorizationTest extends TestCase
{
    public function test_addition_is_a_dedicated_fallback_preserving_gate_responses_and_missing_policy(): void
    {
        $this->actingAs($this->user());
        $access = app(ResourceAccess::class);
        $parent = $this->record();
        $this->assertTrue($access->additionDecision($parent, Post::class)->allowed());
        $this->assertFalse($access->allows('addPost', $parent));
        Gate::policy(Post::class, AdditionPolicy::class);
        $this->assertSame('Closed', $access->additionDecision($parent, Post::class)->message());
        $this->assertSame(404, $access->additionDecision($parent, Post::class)->status());
        $this->assertFalse($access->additionDecision($parent, Model::class)->allowed());
        Gate::before(fn ($user, $ability) => $ability === 'addPost' ? true : null);
        $this->assertTrue($access->additionDecision($parent, Post::class)->allowed());
        $this->assertFalse($access->additionDecision(new NoActionPolicyModel, Post::class)->allowed());
        Gate::after(fn ($user, $ability, $result) => $ability === 'addMissing' ? false : null);
        $this->assertFalse($access->additionDecision($parent, 'Missing')->allowed());
    }

    public function test_missing_methods_fall_back_but_explicit_denials_and_status_survive(): void
    {
        $this->actingAs($this->user());
        $access = app(ResourceAccess::class);
        $record = $this->record();
        $this->assertTrue($access->allows('runAction', $record, true));
        $this->assertFalse($access->allows('runDestructiveAction', $record, true));
        Gate::policy(Post::class, ActionDenyPolicy::class);
        $decision = $access->decision('runAction', $record, true);
        $this->assertFalse($decision->allowed());
        $this->assertSame('Locked', $decision->message());
        $this->assertSame(404, $decision->status());
        $this->assertFalse($access->allows('runDestructiveAction', $record, true));
        Gate::policy(Post::class, ActionMissingPolicy::class);
        $this->assertTrue($access->allows('viewAny', Post::class));
        $this->assertTrue($access->allows('runDestructiveAction', $record, true));
        $this->assertFalse($access->allows('publish', $record));
    }

    public function test_gate_hooks_take_precedence_and_policy_is_required(): void
    {
        $this->actingAs($this->user());
        Gate::before(fn ($user, $ability) => $ability === 'runAction' ? Response::deny('Paused') : null);
        $access = app(ResourceAccess::class);
        $this->assertSame('Paused', $access->decision('runAction', $this->record(), true)->message());
        $this->assertSame('Paused', $access->decision('runAction', $this->record())->message());
        Gate::before(fn () => true);
        $this->assertTrue($access->allows('runDestructiveAction', $this->record()));
        $this->assertFalse($access->allows('viewAny', NoActionPolicyModel::class));
    }
}

class ActionDenyPolicy extends PostPolicy
{
    public function runAction($user, $post): Response
    {
        return Response::denyWithStatus(404, 'Locked');
    }

    public function runDestructiveAction($user, $post): ?bool
    {
        return null;
    }

    public function delete($user, $post): bool
    {
        return true;
    }
}
class ActionMissingPolicy
{
    public function delete($user, $post): bool
    {
        return true;
    }
}
class NoActionPolicyModel extends Model {}

class AdditionPolicy extends PostPolicy
{
    public function addPost($user, $post): Response
    {
        return Response::denyWithStatus(404, 'Closed');
    }

    public function addModel($user, $post): ?bool
    {
        return null;
    }
}
