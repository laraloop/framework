<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrimitiveFieldsTest extends TestCase
{
    use RefreshDatabase;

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
