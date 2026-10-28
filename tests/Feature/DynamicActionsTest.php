<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Laraloop\Actions\Action;
use Laraloop\Forms\Data\FieldData;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class DynamicActionsTest extends TestCase
{
    private function invocation(Post $record, string $page = 'index'): array
    {
        return ['target' => ['kind' => 'record', 'recordKey' => (string) $record->getRouteKey()], 'origin' => ['page' => $page, ...($page === 'index' ? ['query' => ['filters' => '[]', 'page' => 1]] : [])]];
    }

    private function prepare(Post $record, string $page = 'index')
    {
        return $this->getJson('/admin/actions/_actions/toggle/form?'.http_build_query($this->invocation($record, $page)));
    }

    public function test_record_properties_current_permissions_and_applicability_on_all_surfaces(): void
    {
        $this->actingAs($this->user());
        Gate::define('publish', fn () => true);
        Gate::define('unpublish', fn () => Response::deny('Unpublish locked'));
        $draft = $this->record(['title' => 'A draft']);
        $published = $this->record(['title' => 'B published', 'status' => 'published']);
        $this->record(['title' => 'C inapplicable', 'is_featured' => true]);
        $calls = 0;
        $action = Action::make('toggle')->label(fn (Post $record) => $record->status === 'draft' ? 'Publish' : 'Unpublish')
            ->icon(fn (Post $record) => $record->status === 'draft' ? 'publish' : 'unpublish')
            ->authorize(fn (Post $record) => $record->status === 'draft' ? 'publish' : 'unpublish')
            ->applicableWhen(fn (Post $record) => ! $record->is_featured)->disabledWhenUnauthorized()
            ->form(fn () => null)->requiresConfirmation()->action(function () use (&$calls) {
                $calls++;
            });
        ActionResource::$rows = ActionResource::$detail = ActionResource::$edit = [$action];
        $props = $this->page('/admin/actions?sort=title')->assertOk()->json('props');
        $this->assertSame('Publish', $props['table']['rows'][0]['actions'][0]['label']);
        $this->assertSame('unpublish', $props['table']['rows'][1]['actions'][0]['icon']);
        $this->assertTrue($props['table']['rows'][1]['actions'][0]['disabled']);
        $this->assertSame([], $props['table']['rows'][2]['actions']);
        $actionData = $props['table']['rows'][0]['actions'][0];
        $this->assertNull($actionData['behavior']['formUrl']);
        $this->assertSame('Publish', $actionData['behavior']['dialog']['title']);
        foreach (['index', 'detail', 'edit'] as $page) {
            if ($page !== 'index') {
                $this->page('/admin/actions/'.$draft->id.($page === 'edit' ? '/edit' : ''))->assertJsonPath('props.actions.header.0.label', 'Publish');
            }
            $this->prepare($draft, $page)->assertOk()->assertJsonPath('form', null)->assertJsonPath('dialog.confirmLabel', 'Publish');
            $this->post('/admin/actions/_actions/toggle', $this->invocation($draft, $page))->assertRedirect()->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
        }
        $this->assertSame(3, $calls);
        $draft->update(['status' => 'published']);
        $this->prepare($draft)->assertForbidden()->assertJsonPath('message', 'Unpublish locked');
        $this->post('/admin/actions/_actions/toggle', $this->invocation($draft))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $draft->update(['is_featured' => true]);
        $this->prepare($draft)->assertUnprocessable()->assertJsonPath('message', 'No records to process.');
        $this->post('/admin/actions/_actions/toggle', $this->invocation($draft))->assertSessionHasErrors(['_action' => 'No records to process.'], errorBag: 'laraloopAction');
        $this->assertSame(3, $calls);
        ActionResource::$rows = [Action::make('hidden')->authorize(fn () => 'unpublish')->action(fn () => null)];
        $this->page('/admin/actions')->assertJsonCount(0, 'props.table.rows.1.actions');
        $foreign = $this->record(['user_id' => 99]);
        $this->prepare($foreign)->assertNotFound();
    }

    public function test_dynamic_explicit_default_ability_never_enables_fallback(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        foreach (['runAction', 'runDestructiveAction'] as $ability) {
            ActionResource::$rows = [Action::make('toggle')->authorize(fn () => $ability)->disabledWhenUnauthorized()->form(fn () => null)->action(fn () => $this->fail('Unauthorized command'))];
            $this->page('/admin/actions')->assertJsonPath('props.table.rows.0.actions.0.disabled', true);
            $this->prepare($record)->assertForbidden();
            $this->post('/admin/actions/_actions/toggle', $this->invocation($record))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        }
    }

    public function test_form_definition_is_resolved_once_per_row_without_values_or_field_serialization(): void
    {
        $this->actingAs($this->user());
        $this->record();
        $this->record(['status' => 'published']);
        $definitions = 0;
        ActionResource::$rows = [Action::make('toggle')->form(function (Post $record) use (&$definitions) {
            $definitions++;

            return $record->status === 'draft' ? Form::make()->schema([new class('date') extends Date
            {
                public function toData(?FormContext $context = null): FieldData
                {
                    throw new \LogicException('Fields serialized for a row');
                }
            }]) : null;
        })->fillForm(fn () => $this->fail('Values initialized for a row'))->action(fn () => null)];
        $rows = $this->page('/admin/actions')->assertOk()->json('props.table.rows');
        $this->assertSame(2, $definitions);
        $this->assertNotNull($rows[0]['actions'][0]['behavior']['formUrl']);
        $this->assertNull($rows[1]['actions'][0]['behavior']['dialog']);
    }

    public function test_nullable_preparation_and_post_revalidate_persisted_state_and_discard_unrelated_values(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        $values = 0;
        $seen = [];
        ActionResource::$rows = ActionResource::$edit = [Action::make('toggle')->label(fn (Post $record) => $record->status === 'draft' ? 'Publish' : 'Unpublish')
            ->form(fn (Post $record) => $record->status === 'draft' ? Form::make()->schema([Date::make('published_on')->rules(['required'])]) : null)
            ->fillForm(function () use (&$values) {
                $values++;

                return ['published_on' => '2026-10-28'];
            })
            ->action(function (Post $record, array $data) use (&$seen) {
                $seen[] = [$record->title, $data];
            })];
        $this->prepare($record, 'edit')->assertOk()->assertJsonPath('dialog.title', 'Publish')->assertJsonPath('form.values.published_on', '2026-10-28');
        $this->assertSame(1, $values);
        $record->update(['status' => 'published']);
        $this->prepare($record, 'edit')->assertOk()->assertJsonPath('form', null)->assertJsonPath('dialog', null);
        $this->assertSame(1, $values);
        $input = [...$this->invocation($record, 'edit'), 'data' => ['title' => 'Unsaved', 'published_on' => 'malformed']];
        $this->post('/admin/actions/_actions/toggle', $input)->assertRedirect('/admin/actions/'.$record->id.'/edit');
        $this->assertSame([['First post', []]], $seen);
        $record->update(['status' => 'draft']);
        $this->post('/admin/actions/_actions/toggle', $input)->assertSessionHasErrors('published_on', errorBag: 'laraloopAction');
        $this->post('/admin/actions/_actions/toggle', $this->invocation($record))->assertSessionHasErrors('published_on', errorBag: 'laraloopAction');
        $this->assertCount(1, $seen);
        $this->post('/admin/actions/_actions/toggle', [...$input, 'data' => ['title' => 'Unsaved', 'published_on' => '2026-10-28']])->assertRedirect();
        $this->assertSame(['First post', ['published_on' => '2026-10-28']], $seen[1]);
        $this->assertSame('First post', $record->fresh()->title);
        ActionResource::$rows = [Action::make('toggle')->action(fn () => null)];
        $this->prepare($record)->assertNotFound();
    }
}
