<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Notifications\Notification;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\LookupResource;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\TestCase;
use RuntimeException;

class ResourceSaveHooksTest extends TestCase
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
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007', 'status' => 'published']);
    }

    public function test_success_toast_fallback_is_shared_and_preserves_host_after_save(): void
    {
        foreach (['/related/comments', $this->related()] as $url) {
            foreach ([false, true] as $json) {
                foreach ([false, true] as $custom) {
                    Inertia::pullFlashed();
                    RelatedResource::$afterSaving = function (FormContext $context) use ($custom): void {
                        $this->assertTrue($context->record->exists);
                        $this->assertArrayNotHasKey('toast', Inertia::getFlashed()['laraloop'] ?? []);
                        if ($custom) {
                            Notification::make('Host saved')->success()->toast();
                        }
                    };
                    $data = ['body' => 'Toast test', 'post' => '0007'];
                    if ($json) {
                        $this->postJson($url, $data)->assertExactJson(['saved' => true]);
                    } else {
                        $this->post($url, $data)->assertRedirect();
                    }
                    $this->page($url)->assertJsonPath('flash.laraloop.toast.message', $custom ? 'Host saved' : 'Saved');
                    $this->page($url)->assertJsonMissingPath('flash.laraloop.toast');
                }
            }
        }
        Inertia::pullFlashed();
        $this->postJson($this->related(), ['body' => ''])->assertUnprocessable();
        $this->page($this->related())->assertJsonMissingPath('flash.laraloop.toast');
    }

    private function related(): string
    {
        return '/related/parents/0007/comments';
    }

    public function test_preparation_receives_the_filled_model_and_form_context_in_ordinary_and_related_crud(): void
    {
        $field = new class('body') extends Text
        {
            public ?FormContext $context = null;

            public ?Model $filled = null;

            public function validationRules(?FormContext $context = null): array
            {
                $this->context = $context;

                return parent::validationRules($context);
            }

            public function fill(Model $record, mixed $value): void
            {
                $this->filled = $record;
                parent::fill($record, $value);
            }
        };
        LookupResource::$definition = Form::make()->schema([$field->rules(['required'])]);
        $seen = [];
        RelatedResource::$beforeSaving = function (FormContext $context) use ($field, &$seen): void {
            $this->assertSame($field->context, $context);
            $this->assertSame($field->filled, $context->record);
            $this->assertInstanceOf(RelatedResource::class, $context->resource->resource);
            $this->assertSame('tests:related', $context->panel->key());
            $this->assertSame(auth()->user(), $context->request->user());
            $this->assertSame('Input', $context->record->body);
            $seen[] = [$context->operation, $context->relation !== null, $context->record->exists];
            $context->record->body = 'Prepared';
            // The native relation save must impose the parent even after host preparation.
            if ($context->relation !== null) {
                $context->record->parent_title = 'other';
            }
        };
        foreach (['/related/comments', $this->related()] as $url) {
            $this->post($url, ['body' => 'Input'])->assertRedirect();
            $record = LookupComment::latest('id')->firstOrFail();
            $this->assertSame('Prepared', $record->body);
            $this->patch($url.'/'.$record->slug, ['body' => 'Input'])->assertRedirect();
            $this->assertSame('Prepared', $record->fresh()->body);
            if ($url === $this->related()) {
                $this->assertSame('0007', $record->fresh()->parent_title);
            }
        }
        $this->assertSame([['create', false, false], ['edit', false, true], ['create', true, false], ['edit', true, true]], $seen);
    }

    public function test_invalid_forms_and_denied_access_never_enter_preparation(): void
    {
        RelatedResource::$beforeSaving = fn () => $this->fail('Unexpected beforeSave');
        RelatedResource::$afterSaving = fn () => $this->fail('Unexpected afterSave');
        $this->post('/related/comments', ['body' => '', 'post' => '0007'])
            ->assertSessionHasErrors('body', errorBag: 'laraloopResource');
        $this->post($this->related(), ['body' => ''])->assertSessionHasErrors('body', errorBag: 'laraloopResource');
        $this->actingAs($this->user(['manage_comments' => false]));
        $this->post('/related/comments', ['body' => 'No', 'post' => '0007'])->assertForbidden();
        $this->post($this->related(), ['body' => 'No'])->assertForbidden();
        $this->assertSame(0, LookupComment::count());
    }

    public function test_fill_and_preparation_validation_errors_use_the_resource_error_bag(): void
    {
        RelatedResource::$afterSaving = fn () => $this->fail('Unexpected afterSave');
        RelatedResource::$beforeSaving = fn () => throw ValidationException::withMessages(['body' => 'Rejected by preparation']);
        $this->post($this->related(), ['body' => 'Valid'])->assertSessionHasErrors(['body' => 'Rejected by preparation'], errorBag: 'laraloopResource');
        RelatedResource::$beforeSaving = fn () => $this->fail('Fill must stop before preparation');
        LookupResource::$definition = Form::make()->schema([new class('body') extends Text
        {
            public function fill(Model $record, mixed $value): void
            {
                throw ValidationException::withMessages(['body' => 'Rejected by fill']);
            }
        }]);
        $this->post('/related/comments', ['body' => 'Valid'])->assertSessionHasErrors(['body' => 'Rejected by fill'], errorBag: 'laraloopResource');
        $this->assertSame(0, LookupComment::count());
    }

    public function test_preparation_exception_propagates_without_persistence_or_followup(): void
    {
        $calls = 0;
        RelatedResource::$beforeSaving = function () use (&$calls): void {
            $calls++;
            throw new RuntimeException('Preparation failed');
        };
        RelatedResource::$afterSaving = fn () => $this->fail('Unexpected afterSave');
        $this->withoutExceptionHandling();
        try {
            $this->post($this->related(), ['body' => 'Valid']);
            $this->fail('Expected preparation failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Preparation failed', $e->getMessage());
        }
        $this->assertSame(1, $calls);
        $this->assertSame(0, LookupComment::count());
    }

    public function test_reading_actions_and_external_saves_do_not_run_resource_hooks(): void
    {
        RelatedResource::$beforeSaving = fn () => $this->fail('Unexpected beforeSave');
        RelatedResource::$afterSaving = fn () => $this->fail('Unexpected afterSave');
        $record = LookupComment::create(['body' => 'External', 'parent_title' => '0007']);
        $record->update(['body' => 'External edit']);
        foreach (['/related/comments/create', '/related/comments/'.$record->slug, '/related/comments/'.$record->slug.'/edit', $this->related().'/create'] as $url) {
            $this->page($url)->assertOk();
        }
        RelatedResource::$rows = [Action::make('custom')->authorize('update')->action(function ($record): void {
            $record->update(['body' => 'Action']);
        })];
        $this->post('/related/comments/_actions/custom', ['target' => ['kind' => 'record', 'recordKey' => $record->slug], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'sort' => null, 'page' => 1]], 'data' => []])->assertRedirect();
        $this->assertSame('Action', $record->fresh()->body);
        // A Resource without overrides keeps its normal save and redirect.
        $post = $this->record(['title' => 'No hooks']);
        $this->patch('/admin/posts/'.$post->id, ['title' => 'Ordinary', 'status' => 'draft'])->assertRedirect('/admin/posts/'.$post->id.'/edit');
        $this->assertSame('Ordinary', $post->fresh()->title);
    }

    public function test_success_runs_hooks_once_around_save_with_the_same_context_even_for_unchanged_edit(): void
    {
        $events = [];
        $prepared = null;
        LookupComment::saving(function () use (&$events): void {
            $events[] = 'saving';
        });
        LookupComment::creating(function () use (&$events): void {
            $events[] = 'creating';
        });
        LookupComment::saved(function () use (&$events): void {
            $events[] = 'saved';
        });
        RelatedResource::$beforeSaving = function (FormContext $context) use (&$events, &$prepared): void {
            $prepared = $context;
            $this->assertSame('Saved body', $context->record->body);
            if ($context->operation === 'create') {
                $this->assertNull($context->record->getKey());
            } else {
                $this->assertFalse($context->record->isDirty());
            }
            $events[] = 'before';
        };
        RelatedResource::$afterSaving = function (FormContext $context) use (&$events, &$prepared): void {
            $this->assertSame($prepared, $context);
            $this->assertSame($prepared->record, $context->record);
            $this->assertNotNull($context->record->getKey());
            $this->assertTrue($context->record->exists);
            $this->assertSame('Saved body', LookupComment::findOrFail($context->record->getKey())->body);
            $events[] = 'after';
            $context->record->body = 'Not automatically persisted';
        };
        foreach (['/related/comments', $this->related()] as $url) {
            $events = [];
            $response = $this->post($url, ['body' => 'Saved body', 'post' => '0007']);
            $record = LookupComment::latest('id')->firstOrFail();
            $destination = $url === $this->related() ? $url : $url.'/'.$record->slug.'/edit';
            $response->assertRedirect($destination);
            $this->assertSame(['before', 'saving', 'creating', 'saved', 'after'], $events);
            $this->assertSame('Saved body', $record->body);
            $events = [];
            $this->patch($url.'/'.$record->slug, ['body' => 'Saved body', 'post' => '0007'])->assertRedirect($destination);
            $this->assertSame(['before', 'saving', 'saved', 'after'], $events);
            $this->assertSame('Saved body', $record->fresh()->body);
        }
    }

    public function test_eloquent_false_aborts_ordinary_edit_and_related_create_without_followup_or_success(): void
    {
        $record = LookupComment::create(['body' => 'Existing', 'parent_title' => '0007']);
        $before = $attempts = 0;
        RelatedResource::$beforeSaving = function () use (&$before): void {
            $before++;
        };
        RelatedResource::$afterSaving = fn () => $this->fail('Cancelled persistence cannot run afterSave');
        LookupComment::saving(function () use (&$attempts): bool {
            $attempts++;

            return false;
        });
        $this->withoutExceptionHandling();
        foreach ([['PATCH', '/related/comments/'.$record->slug], ['POST', $this->related()]] as [$method, $url]) {
            try {
                $this->call($method, $url, ['body' => 'Cancelled', 'post' => '0007']);
                $this->fail('Expected cancelled persistence');
            } catch (RuntimeException $e) {
                $this->assertSame('Resource persistence was cancelled.', $e->getMessage());
            }
            $this->assertSame('Existing', $record->fresh()->body);
            $this->assertSame(1, LookupComment::count());
            $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        }
        $this->assertSame(2, $before);
        $this->assertSame(2, $attempts);
    }

    public function test_database_failure_does_not_run_followup_or_retry(): void
    {
        $attempts = 0;
        RelatedResource::$beforeSaving = function (FormContext $context): void {
            $context->record->body = null;
        };
        RelatedResource::$afterSaving = fn () => $this->fail('Unexpected afterSave');
        LookupComment::saving(function () use (&$attempts): void {
            $attempts++;
        });
        $this->withoutExceptionHandling();
        try {
            $this->post($this->related(), ['body' => 'Valid before preparation']);
            $this->fail('Expected database constraint failure');
        } catch (QueryException $e) {
            $this->assertStringContainsString('NOT NULL', $e->getMessage());
        }
        $this->assertSame(1, $attempts);
        $this->assertSame(0, LookupComment::count());
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
    }

    public function test_followup_failure_propagates_after_persistence_without_rollback_or_retry(): void
    {
        $attempts = $after = 0;
        LookupComment::saving(function () use (&$attempts): void {
            $attempts++;
        });
        RelatedResource::$afterSaving = function (FormContext $context) use (&$after): void {
            $after++;
            $this->assertNotNull($context->record->getKey());
            throw new RuntimeException('Followup failed');
        };
        $this->withoutExceptionHandling();
        try {
            $this->post($this->related(), ['body' => 'Persisted']);
            $this->fail('Expected followup failure');
        } catch (RuntimeException $e) {
            $this->assertSame('Followup failed', $e->getMessage());
        }
        $this->assertSame('Persisted', LookupComment::sole()->body);
        $this->assertSame(1, $attempts);
        $this->assertSame(1, $after);
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
    }
}
