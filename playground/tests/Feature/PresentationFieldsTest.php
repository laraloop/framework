<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PresentationFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tokenizer_persists_exact_codes_and_free_values_through_the_shared_crud(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        $values = ['title' => 'Tokenizer', 'channels' => ['0', 'email'], 'keywords' => ['review', 'Free words', 'free words']];
        $this->post('/admin/presentation-posts', $values)->assertRedirect();
        $record = Post::sole();
        $url = '/admin/presentation-posts/'.$record->id;
        $this->assertSame($values['channels'], $record->channels);
        $this->assertSame($values['keywords'], $record->keywords);
        $this->getJson($url.'/edit')->assertOk()->assertJsonPath('form.values.channels', $values['channels'])->assertJsonPath('form.values.keywords', $values['keywords']);
        foreach (['channels' => [['unknown'], [0], ['email', 'email'], ['x' => 'email']], 'keywords' => [[[]], [''], [' '], ['one', 'one']]] as $key => $invalids) {
            foreach ($invalids as $invalid) {
                $this->patchJson($url, [...$values, 'title' => 'Wrong', $key => $invalid])->assertUnprocessable()->assertJsonValidationErrors($key);
                $this->assertSame('Tokenizer', $record->fresh()->title);
                $this->assertSame($values[$key], $record->fresh()->getAttribute($key));
            }
        }
        $this->patchJson($url, ['title' => 'Tokenizer'])->assertOk();
        $this->assertSame($values['keywords'], $record->fresh()->keywords);
        $this->patchJson('/admin/posts/'.$record->id, ['title' => 'Tokenizer', 'status' => 'draft', 'keywords' => [], 'channels' => []])->assertOk();
        $this->assertSame($values['keywords'], $record->fresh()->keywords);
        $this->assertSame($values['channels'], $record->fresh()->channels);
        $this->patchJson($url, [...$values, 'channels' => [], 'keywords' => []])->assertOk();
        $this->assertSame([], $record->fresh()->keywords);
        $this->assertSame([], $record->fresh()->channels);
        $this->patchJson($url, [...$values, 'channels' => null, 'keywords' => null])->assertOk();
        $this->assertNull($record->fresh()->keywords);
        $this->assertNull($record->fresh()->channels);
        $this->getJson($url.'/edit')->assertJsonPath('form.values.channels', [])->assertJsonPath('form.values.keywords', []);
    }

    public function test_demo_serializes_shared_readonly_presentations_without_changing_scope(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $record = Post::factory()->create(['user_id' => $user->id, 'title' => '<b>Literal</b>', 'status' => 'published', 'is_featured' => true, 'keywords' => ['review'], 'created_at' => '2026-11-03 10:07:45', 'updated_at' => '2026-11-03 10:07:45', 'published_at' => '2026-11-03 23:07:45']);
        Post::factory()->create(['title' => 'Other owner']);
        $this->get('/admin/presentation-posts')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('table.pagination.total', 1)->where('table.rows.0.cells.title', ['text' => '<b>Literal</b>', 'url' => '/admin/posts/'.$record->id])
            ->where('table.rows.0.cells.status', ['text' => 'Published', 'variant' => 'success', 'icon' => 'laraloop:view'])
            ->where('table.rows.0.cells.description.src', '/images/presentation-example.svg')
            ->where('table.columns.2.width', 140)->where('table.columns.2.props.imageWidth', 80)
            ->where('table.rows.0.cells.created_at.datetime', '2026-11-03T10:07:45.000+00:00')
            ->where('table.rows.0.cells.keywords.items', ['review']));
        $url = '/admin/presentation-posts/'.$record->id;
        $this->getJson($url)->assertOk()->assertJsonPath('detail.schema.0.props.openInNewTab', true)
            ->assertJsonPath('detail.schema.0.content.text', '<b>Literal</b>')->assertJsonPath('detail.schema.1.type', 'badge')
            ->assertJsonPath('detail.schema.2.props.imageWidth', 160)->assertJsonPath('detail.schema.2.content.alt', 'Blue and gold landscape illustration')
            ->assertJsonPath('detail.schema.5.content.datetime', '2026-11-03T10:07:45.000+00:00')
            ->assertJsonPath('detail.schema.6.props.format', 'date_time')->assertJsonPath('detail.schema.7.content.datetime', '2026-11-04T00:07:45+01:00');
        $record->update(['is_featured' => false]);
        $this->getJson($url)->assertJsonPath('detail.schema.2.content.src', null);
    }
}
