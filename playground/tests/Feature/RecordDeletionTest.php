<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecordDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_resource_uses_public_presets_and_scoped_soft_delete_cycle(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $foreign = User::factory()->create();
        $this->actingAs($editor);
        $this->post('/admin/notes', ['title' => 'Public example', 'user_id' => $foreign->id])->assertRedirect();
        $note = Note::sole();
        $this->assertSame($editor->id, $note->user_id);
        Note::forceCreate(['title' => 'Foreign', 'user_id' => $foreign->id]);
        $this->get('/admin/notes')->assertInertia(fn (Assert $page) => $page->where('table.pagination.total', 1)->has('actions.bulk', 3));
        $payload = ['target' => ['kind' => 'record', 'recordKey' => (string) $note->id], 'origin' => ['page' => 'detail']];
        $this->post('/admin/notes/_actions/delete', $payload)->assertRedirect('/admin/notes');
        $this->assertSoftDeleted($note);
        $this->get('/admin/notes/'.$note->id.'/edit')->assertNotFound();
        $this->get('/admin/notes/'.$note->id)->assertInertia(fn (Assert $page) => $page->where('actions.header.0.key', 'restore')->where('actions.header.1.key', 'force-delete'));
        $this->post('/admin/notes/_actions/restore', $payload)->assertRedirect('/admin/notes/'.$note->id);
        $this->assertNull($note->fresh()->deleted_at);
        $this->post('/admin/notes/_actions/delete', $payload)->assertRedirect('/admin/notes');
        $this->post('/admin/notes/_actions/force-delete', $payload)->assertRedirect('/admin/notes');
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
        $this->assertSame(1, Note::count());
    }
}
