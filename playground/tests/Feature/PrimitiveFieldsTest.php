<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrimitiveFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_native_filters_expose_demo_configuration_and_validate_before_index_queries(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $record = Post::factory()->create(['user_id' => $user->id, 'title' => 'Needle', 'description' => 'Other text', 'quantity' => 0, 'rating' => 1.3]);
        Post::factory()->create(['user_id' => $user->id, 'title' => 'Other text', 'quantity' => 2, 'rating' => 0]);
        Post::factory()->create(['title' => 'Needle', 'quantity' => 0, 'rating' => 1.3]);
        $filters = [['field' => '__search', 'operator' => 'contains', 'value' => ['type' => 'string', 'value' => 'Other text']], ['field' => 'title', 'operator' => 'is', 'value' => ['type' => 'string', 'value' => 'Needle']], ['field' => 'quantity', 'operator' => 'is', 'value' => ['type' => 'integer', 'value' => 0]], ['field' => 'rating', 'operator' => 'is', 'value' => ['type' => 'float', 'value' => 1.3]]];
        $url = fn (array $conditions) => '/admin/primitive-posts?'.http_build_query(['filters' => json_encode($conditions)]);
        $response = $this->get($url($filters))->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->where('table.pagination.total', 1)->where('table.rows.0.key', (string) $record->id)->where('tableQuery.filters', $filters)
            ->where('tableQuery.config.fields', function ($fields): bool {
                $indexed = collect($fields)->keyBy('key');
                $this->assertCount(7, $indexed);
                $this->assertSame(['type' => 'string'], $indexed['title']['operators'][0]['value']);
                $this->assertSame(['type' => 'integer', 'minValue' => 0], $indexed['quantity']['operators'][0]['value']);
                $this->assertSame(['type' => 'float', 'minValue' => 0, 'maxValue' => 5, 'units' => 'points'], $indexed['rating']['operators'][0]['value']);

                return true;
            }));
        foreach ([[6, true], ['1.3', false]] as [$value, $representable]) {
            $filters[3]['value']['value'] = $value;
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url($filters))->assertInertia(fn (Assert $page) => $page->where('table', null)->where('tableQuery.valid', false)->where('tableQuery.filters', $representable ? $filters : [])->where('tableQuery.errors.0.condition', 3)->where('tableQuery.errors.0.source', 'filters'));
            $this->assertSame([], array_values(array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], 'from "posts"'))));
        }
    }

    public function test_temporal_crud_validates_before_writes_converts_and_preserves_unmodified_seconds(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        $values = ['title' => 'Temporal', 'quantity' => 1, 'published_on' => '2026-11-03', 'published_at' => '2026-11-04T00:07:45', 'opens_at' => '10:07:45'];
        $this->post('/admin/primitive-posts', $values)->assertRedirect();
        $record = Post::sole();
        $this->assertSame('2026-11-03 23:07:45', $record->getRawOriginal('published_at'));
        $this->assertSame('10:07:45', $record->opens_at);
        $url = '/admin/primitive-posts/'.$record->id;
        $this->getJson($url.'/edit')->assertOk()->assertJsonPath('form.values.published_at', $values['published_at'])->assertJsonPath('form.values.opens_at', $values['opens_at']);
        $this->getJson($url)->assertOk()->assertJsonPath('detail.schema.7.content.datetime', '2026-11-04T00:07:45+01:00')->assertJsonPath('detail.schema.8.content.datetime', '10:07:45');
        foreach ([['published_on' => '2025-12-31'], ['published_on' => '2026-02-30'], ['published_at' => '2026-03-29T02:30'], ['published_at' => '2026-11-03T24:00'], ['published_at' => []], ['opens_at' => '24:00'], ['opens_at' => false]] as $invalid) {
            $this->patchJson($url, [...$values, 'title' => 'Wrong', ...$invalid])->assertUnprocessable()->assertJsonValidationErrors(array_keys($invalid));
            $this->assertSame('Temporal', $record->fresh()->title);
            $this->assertSame('2026-11-03 23:07:45', $record->fresh()->getRawOriginal('published_at'));
        }
        $this->patchJson($url, $values)->assertOk();
        $this->assertSame('10:07:45', $record->fresh()->opens_at);
        $this->patchJson($url, ['title' => 'Other change', 'quantity' => 1])->assertOk();
        $this->assertSame('2026-11-03 23:07:45', $record->fresh()->getRawOriginal('published_at'));
        $this->patchJson($url, [...$values, 'published_at' => '2026-11-04T00:08', 'opens_at' => '10:08'])->assertOk();
        $this->assertSame('2026-11-03 23:08:00', $record->fresh()->getRawOriginal('published_at'));
        $this->assertSame('10:08:00', $record->fresh()->opens_at);
        $this->patchJson($url, [...$values, 'published_on' => null, 'published_at' => null, 'opens_at' => null])->assertOk();
        $this->assertNull($record->fresh()->published_at);
        $this->assertNull($record->fresh()->opens_at);
    }

    public function test_multi_value_fields_save_clear_and_reject_malformed_requests_without_writes(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $values = ['title' => 'Multiple', 'quantity' => 0, 'channels' => ['email', '0', 'web'], 'audiences' => ['partners', 'readers']];
        $this->post('/admin/primitive-posts', $values)->assertRedirect();
        $post = Post::sole();
        $this->assertSame($values['channels'], $post->channels);
        $this->assertSame($values['audiences'], $post->audiences);
        $this->getJson('/admin/primitive-posts/'.$post->id.'/edit')->assertJsonPath('form.values.channels', $values['channels'])->assertJsonPath('form.values.audiences', $values['audiences']);
        $this->get('/admin/primitive-posts')->assertInertia(fn (Assert $page) => $page->where('table.rows.0.cells.channels.items', ['Email', 'Other', 'Web']));
        $this->getJson('/admin/primitive-posts/'.$post->id)->assertJsonPath('detail.schema.4.content.items', ['Email', 'Other', 'Web']);
        foreach (['channels', 'audiences'] as $name) {
            foreach (['web', ['bad'], ['key' => 'web'], [0], [false], [[]], [$values[$name][0], $values[$name][0]]] as $invalid) {
                $this->patchJson('/admin/primitive-posts/'.$post->id, [...$values, 'title' => 'Wrong', $name => $invalid])->assertUnprocessable()->assertJsonValidationErrors($name);
                $this->assertSame('Multiple', $post->fresh()->title);
                $this->assertSame($values[$name], $post->fresh()->getAttribute($name));
            }
        }
        $this->patchJson('/admin/primitive-posts/'.$post->id, ['title' => 'Multiple', 'quantity' => 1])->assertOk();
        $this->assertSame($values['channels'], $post->fresh()->channels);
        // A Resource without these Fields must preserve both attributes even if supplied.
        $this->patchJson('/admin/posts/'.$post->id, ['title' => 'Multiple', 'status' => 'draft', 'channels' => [], 'audiences' => []])->assertOk();
        $this->assertSame($values['channels'], $post->fresh()->channels);
        $this->assertSame($values['audiences'], $post->fresh()->audiences);
        $this->patchJson('/admin/primitive-posts/'.$post->id, [...$values, 'channels' => [], 'audiences' => []])->assertOk();
        $this->assertSame([], $post->fresh()->channels);
        $this->assertSame([], $post->fresh()->audiences);
        $this->getJson('/admin/primitive-posts/'.$post->id.'/edit')->assertJsonPath('form.values.channels', [])->assertJsonPath('form.values.audiences', []);
    }

    public function test_create_update_validation_and_action_use_the_ordinary_save_path(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post('/admin/primitive-posts', ['title' => 'Primitive', 'description' => "A\nB", 'quantity' => 0, 'rating' => 1.3])->assertRedirect();
        $post = Post::sole();
        $this->assertSame(0, $post->quantity);
        $this->assertSame(1.3, $post->rating);
        $this->assertSame("A\nB", $post->description);
        foreach ([['quantity' => -1], ['quantity' => 1.3], ['quantity' => null], ['quantity' => 9007199254740992], ['rating' => 6], ['rating' => 'bad'], ['description' => str_repeat('x', 2001)]] as $invalid) {
            $this->patchJson('/admin/primitive-posts/'.$post->id, ['title' => 'Wrong', 'quantity' => 2, ...$invalid])->assertUnprocessable();
            $this->assertSame('Primitive', $post->fresh()->title);
        }
        $this->patchJson('/admin/primitive-posts/'.$post->id, ['title' => 'Updated', 'quantity' => '2', 'rating' => null, 'description' => null])->assertOk();
        $this->assertSame(2, $post->fresh()->quantity);
        $this->assertNull($post->fresh()->rating);
        $payload = ['target' => ['kind' => 'record', 'recordKey' => (string) $post->id], 'origin' => ['page' => 'detail'], 'data' => ['quantity' => 3]];
        $this->post('/admin/primitive-posts/_actions/set-quantity', $payload)->assertRedirect();
        $this->assertSame(3, $post->fresh()->quantity);
        $payload['data']['quantity'] = -1;
        $this->post('/admin/primitive-posts/_actions/set-quantity', $payload)->assertSessionHasErrors('quantity', errorBag: 'laraloopAction');
        $this->assertSame(3, $post->fresh()->quantity);
        $this->getJson('/admin/primitive-posts/'.$post->id.'/edit')->assertOk()->assertJsonPath('form.values.quantity', 3);
    }

    public function test_numeric_sort_and_reading_are_independent_of_localized_display(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        Post::factory()->create(['user_id' => $user->id, 'quantity' => 10, 'rating' => null]);
        $post = Post::factory()->create(['user_id' => $user->id, 'quantity' => 2, 'rating' => 1.3]);
        $this->get('/admin/primitive-posts?sort=quantity')->assertInertia(fn (Assert $p) => $p->where('table.rows.0.key', (string) $post->id)->where('table.rows.0.cells.rating.text', '1.3'));
        $this->get('/localization/primitive-posts?sort=quantity')->assertInertia(fn (Assert $p) => $p->where('table.rows.0.key', (string) $post->id)->where('table.rows.0.cells.rating.text', '1,3'));
        $this->getJson('/localization/primitive-posts/'.$post->id)->assertJsonPath('detail.schema.2.content.text', '2')->assertJsonPath('detail.schema.3.content.text', '1.3 / 5');
    }
}
