<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\EmailAuthenticationUser;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\QueuedActionsTestCase;

class QueuedActionExecutionTest extends QueuedActionsTestCase
{
    public function test_current_identity_request_and_locale_are_scoped_and_restored_between_jobs(): void
    {
        $seen = [];
        ActionResource::$rows = [$this->command()->action(function (Post $post) use (&$seen) {
            $seen[] = [Auth::id(), request()->user()->id, app()->getLocale(), request()->route('_laraloop_panel'), request()->isMethod('POST')];
            $post->update(['status' => 'published']);
        })];
        $one = $this->record();
        $this->withHeader('X-Locale', 'it');
        $job1 = $this->accept($this->input($one));
        $user2 = AuthenticationUser::create(['email' => 'second@example.test', 'password' => 'unused']);
        $two = $this->record(['user_id' => $user2->id]);
        $this->actingAs($user2, 'panel')->withHeader('X-Locale', 'en');
        $job2 = $this->accept($this->input($two));
        Auth::guard('panel')->forgetUser();
        Auth::shouldUse('web');
        $request = request();
        $locale = app()->getLocale();
        $resolver = Auth::userResolver();
        $this->assertNull($this->execute($job1));
        $this->assertNull($this->execute($job2));
        $this->assertSame([[1, 1, 'it', 'tests:notifications', true], [2, 2, 'en', 'tests:notifications', true]], $seen);
        $this->assertSame('web', Auth::getDefaultDriver());
        $this->assertFalse(Auth::guard('panel')->hasUser());
        $this->assertSame($request, request());
        $this->assertSame($locale, app()->getLocale());
        $this->assertSame($resolver, Auth::userResolver());
        $this->assertSame('completed', $this->state($job1)->status);
        $this->assertNotNull($this->state($job1)->started_at);
        $this->assertNotNull($this->state($job1)->finished_at);
        $this->assertNull($this->execute($job1));
        $job1->failed(new \RuntimeException('late'));
        $this->assertCount(2, $seen);
        $this->assertSame('completed', $this->state($job1)->status);
    }

    public function test_global_selection_is_current_and_callback_receives_one_collection_with_exclusions(): void
    {
        $a = $this->record();
        $b = $this->record();
        $calls = [];
        ActionResource::$bulk = [$this->command()->action(function (Collection $posts) use (&$calls) {
            $calls[] = $posts->modelKeys();
            $posts->each(fn ($post) => $post->update(['status' => 'published']));
        })];
        $job = $this->accept($this->input(selection: ['mode' => 'all', 'excluded' => [(string) $b->id]]));
        $c = $this->record();
        $foreign = $this->record(['user_id' => 999]);
        $this->assertNull($this->execute($job));
        $this->assertSame([[$a->id, $c->id]], $calls);
        $this->assertSame('draft', $b->fresh()->status);
        $this->assertSame('draft', $foreign->fresh()->status);
    }

    public function test_manual_missing_record_rejects_entire_invocation_before_callback(): void
    {
        $a = $this->record();
        $b = $this->record();
        $calls = 0;
        ActionResource::$bulk = [$this->command()->action(function () use (&$calls) {
            $calls++;
        })];
        $job = $this->accept($this->input(selection: ['mode' => 'ids', 'ids' => [(string) $a->id, (string) $b->id]]));
        $b->delete();
        $this->assertNotNull($this->execute($job));
        $this->assertSame(0, $calls);
        $this->assertSame('failed', $this->state($job)->status);
    }

    public function test_policy_block_skip_and_empty_applicability_use_current_resolver(): void
    {
        $a = $this->record(['title' => 'Allowed']);
        $b = $this->record(['title' => 'Denied']);
        $calls = [];
        Gate::define('publish', fn ($user, $post) => $post->title === 'Allowed');
        $action = $this->command()->authorize('publish')->action(function (Collection $posts) use (&$calls) {
            $calls[] = $posts->modelKeys();
        });
        ActionResource::$bulk = [$action];
        $input = $this->input(selection: ['mode' => 'all', 'excluded' => []]);
        $blocked = $this->accept($input);
        $this->assertNotNull($this->execute($blocked));
        $this->assertSame([], $calls);
        ActionResource::$bulk = [$action->skipUnauthorizedRecords()];
        $skipped = $this->accept($input);
        $this->assertNull($this->execute($skipped));
        $this->assertSame([[$a->id]], $calls);
        $this->assertSame('warning', $this->state($skipped)->result['tone']);
        ActionResource::$bulk = [$action->applicableWhen(fn () => false)];
        $empty = $this->accept($input);
        $this->assertNotNull($this->execute($empty));
        $this->assertCount(1, $calls);
    }

    public function test_revoked_panel_deleted_actor_and_removed_action_fail_without_effects(): void
    {
        $post = $this->record();
        ActionResource::$rows = [$this->command()];
        $jobs = [$this->accept($this->input($post)), $this->accept($this->input($post)), $this->accept($this->input($post))];
        Gate::define('accessLaraloopPanel', fn () => false);
        $this->assertNotNull($this->execute($jobs[0]));
        Gate::define('accessLaraloopPanel', fn () => true);
        ActionResource::$rows = [];
        $this->assertNotNull($this->execute($jobs[1]));
        AuthenticationUser::find(1)->delete();
        $this->assertNotNull($this->execute($jobs[2]));
        $this->assertSame('draft', $post->fresh()->status);
    }

    public function test_operation_permission_revoked_after_acceptance_is_reloaded_before_execution(): void
    {
        $actor = AuthenticationUser::findOrFail(1);
        $actor->update(['manage_posts' => true]);
        $this->actingAs($actor, 'panel');
        Gate::before(fn ($user, $ability) => $ability === 'update' && ! $user->manage_posts ? false : null);
        $post = $this->record();
        $calls = 0;
        ActionResource::$rows = [$this->command()->action(function (Post $post) use (&$calls) {
            $calls++;
            $post->update(['status' => 'published']);
        })];
        $this->assertTrue(Gate::forUser($actor)->allows('update', $post));
        $job = $this->accept($this->input($post));
        $this->assertSame('queued', $this->state($job)->status);

        AuthenticationUser::whereKey($actor->id)->update(['manage_posts' => false]);
        $this->assertTrue(Gate::forUser($actor)->allows('update', $post));
        $this->assertFalse(Gate::forUser($actor->fresh())->allows('update', $post));
        $this->assertNotNull($this->execute($job));
        $this->assertSame('failed', $this->state($job)->status);
        $this->assertSame(trans('laraloop::messages.not_allowed'), $this->state($job)->result['message']);
        $this->assertSame(0, $calls);
        $this->assertSame('draft', $post->fresh()->status);
    }

    public function test_standalone_registration_and_form_revalidation_without_refilling(): void
    {
        $fills = 0;
        $calls = [];
        ActionResource::$standalone = [Action::make('run')->authorize('create')->queue('operations')->form(Form::make()->schema([Text::make('note')->rules(['required'])]))
            ->fillForm(function () use (&$fills) {
                $fills++;

                return ['note' => 'initial'];
            })->action(function (array $data) use (&$calls) {
                $calls[] = $data;
            })];
        $job = $this->accept([...$this->input(), 'data' => ['note' => 'accepted']]);
        $this->assertNull($this->execute($job));
        $this->assertSame([['note' => 'accepted']], $calls);
        $this->assertSame(0, $fills);
        $invalid = $this->accept([...$this->input(), 'data' => ['note' => 'accepted']]);
        ActionResource::$standalone[0]->form(Form::make()->schema([Text::make('required_new')->rules(['required'])]));
        $this->assertNotNull($this->execute($invalid));
        $this->assertCount(1, $calls);
        ActionResource::$bulk = [$this->command()->action(function (Collection $posts) use (&$calls) {
            $calls[] = $posts->pluck('status')->all();
        })];
        $this->record(['status' => 'draft']);
        $this->record(['status' => 'published']);
        $specific = $this->accept($this->input(selection: ['mode' => 'all', 'excluded' => []]), '/inbox/action-published/_actions/run');
        $this->assertNull($this->execute($specific));
        $this->assertSame(['published'], end($calls));
    }

    public function test_failure_after_effects_and_incompatible_return_do_not_retry_or_expose_details(): void
    {
        $post = $this->record();
        $calls = 0;
        ActionResource::$rows = [$this->command()->action(function (Post $post) use (&$calls) {
            $calls++;
            $post->update(['status' => 'published']);
            throw new \RuntimeException('private secret');
        })];
        $job = $this->accept($this->input($post));
        $before = request();
        $this->assertNotNull($this->execute($job));
        $this->assertSame($before, request());
        $this->assertSame('published', $post->fresh()->status);
        $this->assertSame('The operation failed.', $this->state($job)->result['message']);
        $this->execute($job);
        $this->assertSame(1, $calls);
        ActionResource::$rows = [$this->command()->action(fn () => redirect('/host'))];
        $bad = $this->accept($this->input($post));
        $this->assertNotNull($this->execute($bad));
        $this->assertSame('failed', $this->state($bad)->status);
        $this->assertSame(1, $bad->tries);
        $this->assertTrue($bad->failOnTimeout);
    }

    public function test_auth_identifier_is_not_assumed_to_be_the_model_primary_key(): void
    {
        config(['auth.providers.users.model' => EmailAuthenticationUser::class]);
        $actor = EmailAuthenticationUser::findOrFail(1);
        $this->actingAs($actor, 'panel');
        ActionResource::$rows = [$this->command()];
        $post = $this->record();
        $job = $this->accept($this->input($post));
        $this->assertSame('editor@example.test', $this->state($job)->actor_id);
        $this->assertSame($actor->getMorphClass(), $this->state($job)->actor_type);
        $this->assertNull($this->execute($job));
        $this->getJson('/inbox/notifications/operations/'.$job->operationId)->assertOk();
        $changed = $this->accept($this->input($post));
        config(['auth.providers.users.model' => AuthenticationUser::class]);
        $this->assertNotNull($this->execute($changed));
        $this->assertSame('failed', $this->state($changed)->status);
    }

    public function test_detail_and_edit_use_current_local_definitions_and_cleanup_after_failure_before_another_actor(): void
    {
        $one = $this->record();
        $calls = [];
        ActionResource::$detail = [$this->command()->action(function () {
            throw new \RuntimeException('private');
        })];
        $failed = $this->accept($this->input($one, page: 'detail'));
        $second = AuthenticationUser::create(['email' => 'second@example.test', 'password' => 'unused']);
        $two = $this->record(['user_id' => $second->id]);
        $this->actingAs($second, 'panel');
        ActionResource::$editFactory = function ($context) use (&$calls) {
            $this->assertSame('edit', $context->operation);
            $this->assertSame(2, $context->record->user_id);

            return Form::make()->actions([$this->command()->action(function ($post) use (&$calls) {
                $calls[] = [auth()->id(), request()->user()->id, $post->user_id];
            })]);
        };
        $next = $this->accept($this->input($two, page: 'edit'));
        $previous = request();
        Auth::guard('panel')->forgetUser();
        Auth::shouldUse('web');
        $this->assertNotNull($this->execute($failed));
        $this->assertFalse(Auth::guard('panel')->hasUser());
        $this->assertSame($previous, request());
        $this->assertNull($this->execute($next));
        $this->assertSame([[2, 2, 2]], $calls);
        $this->assertSame('web', Auth::getDefaultDriver());
        // A changed declaration must not silently execute synchronously in the worker.
        $this->actingAs($second, 'panel');
        ActionResource::$rows = [$this->command()];
        $changed = $this->accept($this->input($two));
        ActionResource::$rows = [Action::make('run')->authorize('update')->action(function () {
            $this->fail('Removed opt-in executed.');
        })];
        $this->assertNotNull($this->execute($changed));
    }
}
