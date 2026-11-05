<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasOneRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_profile_uses_shared_crud_and_unique_host_link(): void
    {
        $this->withoutVite();
        $editor = User::factory()->create();
        $author = User::factory()->create(['can_manage_posts' => false]);
        $other = User::factory()->create();
        $this->actingAs($editor);
        $base = '/admin/relation-users/'.$author->id.'/profile';
        $this->get($base)->assertOk();
        $this->get($base.'/create')->assertOk();
        $this->post($base, ['user' => (string) $other->id, 'job_title' => 'Designer', 'bio' => 'Profile'])->assertRedirect($base);
        $profile = Profile::firstOrFail();
        $this->assertSame($author->id, $profile->user_id);
        $this->get($base.'/create')->assertForbidden();
        $this->post($base, ['job_title' => 'Duplicate'])->assertForbidden();
        $this->get($base.'/'.$profile->id.'/edit')->assertOk();
        $this->patch($base.'/'.$profile->id, ['job_title' => 'Senior designer', 'user' => (string) $other->id])->assertRedirect($base);
        $this->assertSame('Senior designer', $profile->fresh()->job_title);
        $this->assertSame($author->id, $profile->fresh()->user_id);
        $this->get('/admin/profiles/'.$profile->id)->assertOk();
        $this->actingAs($author);
        $this->get($base)->assertOk();
        $this->patch($base.'/'.$profile->id, ['job_title' => 'Denied'])->assertForbidden();
        $this->assertSame('Senior designer', $profile->fresh()->job_title);
        $this->expectException(QueryException::class);
        Profile::create(['user_id' => $author->id, 'job_title' => 'Duplicate']);
    }
}
