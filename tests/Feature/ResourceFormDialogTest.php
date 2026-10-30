<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\FormContext;
use Laraloop\Notifications\Notification;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\Fixtures\RelatedParent;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\SoftRelatedComment;
use Laraloop\Tests\Fixtures\User;
use Laraloop\Tests\TestCase;
use RuntimeException;

class ResourceFormDialogTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelatedProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->integer('tenant');
            $table->string('parent_title')->nullable();
            $table->string('body');
            $table->softDeletes();
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007', 'status' => 'published']);
    }

    private function related(): string
    {
        return '/related/parents/0007/comments';
    }

    private function child(array $data = []): LookupComment
    {
        return LookupComment::create(['body' => 'Existing', 'parent_title' => '0007', ...$data]);
    }

    public function test_panel_behavior_reuses_the_resource_preparation_url(): void
    {
        RelatedResource::$standalone = [CreateAction::make()->panel()];
        $this->page($this->related())->assertJsonPath('props.relation.actions.0.behavior.presentation', 'panel');
        $this->getJson($this->related().'/create')->assertOk()->assertJsonPath('form.maxWidth', 720);
    }

    public function test_dialog_is_local_to_supported_navigation_and_default_links_remain_pages(): void
    {
        $child = $this->child();
        foreach ([CreateAction::make(), CreateAction::make()->dialog(false)] as $create) {
            RelatedResource::$standalone = [$create];
            $this->page($this->related())->assertJsonPath('props.relation.actions.0.behavior.kind', 'link');
        }
        RelatedResource::$standalone = [CreateAction::make()->dialog()];
        RelatedResource::$rows = [EditAction::make()->dialog()];
        $props = $this->page($this->related())->assertOk()->json('props');
        $this->assertSame(['presentation' => 'dialog', 'kind' => 'resource-form', 'formUrl' => $this->related().'/create'], $props['relation']['actions'][0]['behavior']);
        $this->assertSame(['presentation' => 'dialog', 'kind' => 'resource-form', 'formUrl' => $this->related().'/'.$child->slug.'/edit'], $props['table']['rows'][0]['actions'][0]['behavior']);
        $this->assertTrue($props['relation']['actions'][0]['primary']);
        foreach ([
            [CreateAction::make()->dialog(), 'Table.bulkActions'],
            [EditAction::make()->dialog(), 'Detail.actions'],
            [EditAction::make()->dialog(), 'Form.actions'],
            [ViewAction::make()->dialog(), 'Form.actions'],
            [Action::make('custom')->url('/')->dialog(), 'Table.rowActions'],
            [Action::make('custom')->action(fn () => null)->dialog(), 'Table.rowActions'],
        ] as [$action, $group]) {
            try {
                Action::definitions([$action], $group);
                $this->fail('Unsupported Dialog group was accepted.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($group, $exception->getMessage());
            }
        }
    }

    public function test_json_preparation_shares_fields_values_and_operation_without_header_actions(): void
    {
        $child = $this->child();
        foreach (['/related/comments/create', '/related/comments/'.$child->slug.'/edit'] as $url) {
            $page = $this->page($url, ['Accept' => 'application/json'])->assertOk()->assertJsonPath('component', 'ResourceForm');
            $json = $this->getJson($url)->assertOk()->assertJsonPath('subtitle', str_ends_with($url, '/create') ? null : 'Comments #'.$child->getKey());
            $this->assertEqualsCanonicalizing(['formKey', 'operation', 'title', 'subtitle', 'form', 'submit'], array_keys($json->json()));
            foreach (['formKey', 'operation', 'form', 'submit'] as $key) {
                $this->assertSame($page->json('props.'.$key), $json->json($key));
            }
            $json->assertJsonPath('title', ($json->json('operation') === 'create' ? 'Create' : 'Edit'));
            $this->assertContains('Accept', $json->baseResponse->getVary());
            $this->assertContains('X-Inertia', $json->baseResponse->getVary());
            $this->assertContains('Accept', $page->baseResponse->getVary());
            $this->get($url, ['Accept' => 'text/html'])->assertOk()->assertSee('data-page', false);
        }
        RelatedResource::$edit = [ViewAction::make()->label(fn () => throw new RuntimeException('Header must not be prepared'))];
        $this->getJson('/related/comments/'.$child->slug.'/edit')->assertOk();
        // The UI flag is not a permission or an endpoint requirement.
        $this->getJson('/related/comments/create')->assertOk();
        $this->getJson('/related/comments/actions/edit/form?target[kind]=record&target[recordKey]='.$child->slug.'&origin[page]=edit')->assertNotFound();
    }

    public function test_json_save_runs_hooks_and_delivers_feedback_once_on_the_next_inertia_visit(): void
    {
        $seen = [];
        RelatedResource::$beforeSaving = function (FormContext $context) use (&$seen) {
            $this->assertSame('Input', $context->record->body);
            $seen[] = ['before', $context->operation];
            $context->record->body = 'Prepared';
        };
        RelatedResource::$afterSaving = function (FormContext $context) use (&$seen) {
            $this->assertNotNull($context->record->getKey());
            $seen[] = ['after', $context->operation];
        };
        $this->postJson('/related/comments', ['body' => 'Input', 'post' => '0007'])->assertOk()->assertExactJson(['saved' => true]);
        $this->page($this->related())->assertJsonPath('flash.laraloop.toast.message', 'Saved');
        $child = LookupComment::firstOrFail();
        $this->patchJson('/related/comments/'.$child->slug, ['body' => 'Input', 'post' => '0007'])->assertOk()->assertExactJson(['saved' => true]);
        $this->assertSame([['before', 'create'], ['after', 'create'], ['before', 'edit'], ['after', 'edit']], $seen);
        $this->assertSame('Prepared', $child->fresh()->body);
        $this->page($this->related())->assertJsonPath('flash.laraloop.toast.message', 'Saved');
        $this->page($this->related())->assertJsonMissingPath('flash.laraloop.toast');

        RelatedResource::$afterSaving = function () {
            Notification::make('Host saved')->success()->toast();
            Notification::make('Host notice')->warning()->banner();
        };
        $this->patchJson('/related/comments/'.$child->slug, ['body' => 'Input', 'post' => '0007'])->assertExactJson(['saved' => true]);
        $this->page($this->related())->assertJsonPath('flash.laraloop.toast.message', 'Host saved')->assertJsonPath('flash.laraloop.banner.message', 'Host notice');
        $this->page($this->related())->assertJsonMissingPath('flash.laraloop');
        RelatedResource::$afterSaving = null;
        $this->patch('/related/comments/'.$child->slug, ['body' => 'Input', 'post' => '0007'])->assertRedirect('/related/comments/'.$child->slug.'/edit');
    }

    public function test_validation_and_access_are_rechecked_without_writes_or_success(): void
    {
        $child = $this->child();
        $this->patchJson('/related/comments/'.$child->slug, ['body' => '', 'post' => 'missing'])->assertUnprocessable()->assertJsonValidationErrors(['body', 'post']);
        $this->assertSame('Existing', $child->fresh()->body);
        $this->page($this->related())->assertJsonMissingPath('flash.laraloop');
        foreach ([['panel' => false], ['view_comments' => false], ['manage_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->getJson('/related/comments/create')->assertForbidden();
            $this->postJson('/related/comments', ['body' => 'No', 'post' => '0007'])->assertForbidden();
            $this->getJson('/related/comments/'.$child->slug.'/edit')->assertForbidden();
            $this->patchJson('/related/comments/'.$child->slug, ['body' => 'No', 'post' => '0007'])->assertForbidden();
        }
        $this->actingAs($this->user());
        $foreign = $this->child(['tenant' => 2]);
        $this->getJson('/related/comments/'.$foreign->slug.'/edit')->assertNotFound();
        $this->patchJson('/related/comments/'.$foreign->slug, ['body' => 'No'])->assertNotFound();
        $trashed = SoftRelatedComment::create(['body' => 'Trashed', 'parent_title' => '0007']);
        $trashed->delete();
        $this->getJson('/related/soft-comments/'.$trashed->slug.'/edit')->assertNotFound();
        $this->patchJson('/related/soft-comments/'.$trashed->slug, ['body' => 'No'])->assertNotFound();
    }

    public function test_json_failures_restore_initial_flash_without_followup_success_or_retry(): void
    {
        $child = $this->child();
        $this->withoutExceptionHandling();
        foreach (['before', 'cancelled', 'after'] as $failure) {
            $calls = [];
            Inertia::pullFlashed();
            Notification::make('Previous notice')->warning()->banner();
            RelatedResource::$beforeSaving = function () use (&$calls, $failure) {
                $calls[] = 'before';
                Notification::make('Must not survive')->success()->toast();
                if ($failure === 'before') {
                    throw new RuntimeException('Host failure');
                }
            };
            RelatedResource::$afterSaving = function () use (&$calls, $failure) {
                $calls[] = 'after';
                Notification::make('Must not survive')->success()->banner();
                if ($failure === 'after') {
                    throw new RuntimeException('Host failure');
                }
            };
            LookupComment::saving(fn () => $failure === 'cancelled' ? false : null);
            try {
                $this->patchJson('/related/comments/'.$child->slug, ['body' => $failure, 'post' => '0007']);
                $this->fail('Failure must propagate.');
            } catch (RuntimeException $exception) {
                $this->assertSame($failure === 'cancelled' ? 'Resource persistence was cancelled.' : 'Host failure', $exception->getMessage());
            } finally {
                LookupComment::flushEventListeners();
            }
            $this->assertSame($failure === 'after' ? ['before', 'after'] : ['before'], $calls);
            $this->assertSame($failure === 'after' ? 'after' : 'Existing', $child->fresh()->body);
            $this->page($this->related())->assertJsonMissingPath('flash.laraloop.toast')->assertJsonPath('flash.laraloop.banner.message', 'Previous notice');
            $this->page($this->related())->assertJsonMissingPath('flash.laraloop');
        }
    }

    public function test_related_json_uses_the_registered_form_pinned_parent_and_same_hooks(): void
    {
        $seen = [];
        RelatedResource::$afterSaving = function (FormContext $context) use (&$seen) {
            $this->assertInstanceOf(RelatedResource::class, $context->resource->resource);
            $this->assertNotNull($context->relation);
            $seen[] = $context->operation;
        };
        $prepared = $this->getJson($this->related().'/create')->assertOk()->assertJsonPath('title', 'Create')->assertJsonPath('form.values.post', '0007');
        $this->assertTrue($prepared->json('form.schema.0.schema.1.schema.0.props.isDisabled'));
        $this->postJson($prepared->json('submit.url'), ['body' => 'Related', 'post' => 'forged', 'parent_title' => 'forged', 'tenant' => 9])->assertExactJson(['saved' => true]);
        $child = LookupComment::firstOrFail();
        $edit = $this->getJson($this->related().'/'.$child->slug.'/edit')->assertJsonPath('title', 'Edit')->assertJsonPath('subtitle', 'Comments #'.$child->getKey());
        $this->patchJson($edit->json('submit.url'), ['body' => 'Edited', 'post' => 'forged'])->assertExactJson(['saved' => true]);
        $this->assertSame(['create', 'edit'], $seen);
        $this->assertSame('0007', $child->fresh()->parent_title);
        $this->assertSame(1, $child->fresh()->tenant);
        $this->assertSame('Edited', $child->fresh()->body);
        $this->page($this->related())->assertJsonPath('flash.laraloop.toast.message', 'Saved');
        $this->patch($edit->json('submit.url'), ['body' => 'Page'])->assertRedirect($this->related());
    }

    public function test_related_preparation_and_submit_preserve_parent_and_child_boundaries(): void
    {
        $child = $this->child();
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false], ['view_comments' => false], ['manage_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->getJson($this->related().'/create')->assertForbidden();
            $this->postJson($this->related(), ['body' => 'No'])->assertForbidden();
            $this->getJson($this->related().'/'.$child->slug.'/edit')->assertForbidden();
            $this->patchJson($this->related().'/'.$child->slug, ['body' => 'No'])->assertForbidden();
        }
        $this->actingAs($this->user());
        foreach ([['parent_title' => 'elsewhere'], ['tenant' => 2], ['body' => 'filtered']] as $data) {
            $foreign = $this->child($data);
            $this->getJson($this->related().'/'.$foreign->slug.'/edit')->assertNotFound();
            $this->patchJson($this->related().'/'.$foreign->slug, ['body' => 'No'])->assertNotFound();
        }
        Gate::policy(RelatedParent::class, DialogAdditionDeniedPolicy::class);
        $this->getJson($this->related().'/create')->assertForbidden();
        $this->postJson($this->related(), ['body' => 'No'])->assertForbidden();
        // Existing membership still permits Edit; add policy is not update authorization.
        $this->getJson($this->related().'/'.$child->slug.'/edit')->assertOk();
    }
}

class DialogAdditionDeniedPolicy extends PostPolicy
{
    public function addLookupComment(User $user, RelatedParent $post): bool
    {
        return false;
    }
}
