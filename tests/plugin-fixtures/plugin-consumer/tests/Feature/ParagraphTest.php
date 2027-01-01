<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ParagraphTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $email = 'admin@example.com'): void
    {
        $this->actingAs(User::factory()->create(['email' => $email]));
    }

    public function test_installed_field_saves_and_entry_reads_normalized_plain_text(): void
    {
        $this->loginAs();
        $body = "First paragraph.\n\nSecond paragraph. <em>Plain text</em>";
        $this->post('/admin/posts', ['title' => '  Created  ', 'body' => '  '.$body.'  '])->assertRedirect('/admin/posts/1/edit');
        $record = Post::query()->firstOrFail();
        $this->assertSame('Created', $record->title);
        $this->assertSame($body, $record->body);
        $this->get('/admin/posts/1')->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('detail.schema.1.type', 'laraloop-examples:paragraph')
                ->where('detail.schema.1.content.text', $body));
        $this->patch('/admin/posts/1', ['title' => 'Edited', 'body' => $body.'!'])->assertRedirect('/admin/posts/1/edit');
        $this->assertSame($body.'!', $record->fresh()->body);
    }

    public function test_required_and_length_validation_keep_the_record_unchanged(): void
    {
        $this->loginAs();
        $record = Post::query()->create(['title' => 'Original', 'body' => 'Original body']);
        foreach (['   ', str_repeat('x', 2001)] as $invalid) {
            $this->from('/admin/posts/1/edit')->patch('/admin/posts/1', ['title' => 'Draft', 'body' => $invalid])
                ->assertRedirect('/admin/posts/1/edit')->assertSessionHasErrors(['body'], errorBag: 'laraloopResource');
            $this->assertSame('Original body', $record->fresh()->body);
            $this->assertSame('Original', $record->fresh()->title);
        }
        $this->patch('/admin/posts/1', ['title' => 'Boundary', 'body' => str_repeat('x', 2000)])->assertSessionHasNoErrors();
        $this->assertSame(2000, strlen($record->fresh()->body));
    }

    public function test_read_permission_does_not_grant_update_permission(): void
    {
        $this->loginAs('reader@example.com');
        $record = Post::query()->create(['title' => 'Protected', 'body' => 'Protected body']);
        $this->get('/admin/posts/1')->assertOk();
        $this->patch('/admin/posts/1', ['title' => 'Changed', 'body' => 'Changed body'])->assertForbidden();
        $this->assertSame('Protected', $record->fresh()->title);
        $this->assertSame('Protected body', $record->fresh()->body);
    }
}
