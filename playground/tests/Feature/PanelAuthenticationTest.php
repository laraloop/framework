<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laraloop\Auth\ResetPasswordNotification;
use Tests\TestCase;

class PanelAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_native_login_and_host_share_session_but_panel_access_remains_separate(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['email' => 'editor@example.test']);
        $post = Post::factory()->create(['user_id' => $user->id]);
        $this->get('/auth/posts')->assertRedirect('/auth/login');
        $this->post('/auth/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/auth/posts');
        $this->get('/admin/posts')->assertOk();
        $this->getJson('/auth/posts/'.$post->id)->assertOk();
        $this->get('/auth-it/posts')->assertOk()->assertSee('lang="it"', false);
        $this->post('/auth/logout')->assertRedirect('/auth/login');
        $this->get('/admin/posts')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/posts');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $user->update(['can_access_panel' => false]);
        Auth::forgetGuards();
        $this->post('/auth/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/auth/posts');
        $this->get('/auth/posts')->assertForbidden();
        $this->post('/auth/logout')->assertRedirect('/auth/login');
    }

    public function test_real_host_broker_notification_and_reset_work_in_italian(): void
    {
        $this->withoutVite();
        Notification::fake();
        $user = User::factory()->create(['email' => 'editor@example.test']);
        $this->post('/auth-it/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $notice = Notification::sent($user, ResetPasswordNotification::class)->sole();
        $this->assertSame('it', $notice->locale);
        $this->get($notice->url)->assertOk()->assertSee('lang="it"', false);
        $this->post('/auth-it/reset-password', ['token' => 'invalid', 'email' => $user->email, 'password' => 'changed-password', 'password_confirmation' => 'different'])->assertSessionHasErrors(['password' => 'La conferma del campo password non corrisponde.']);
        $token = basename(parse_url($notice->url, PHP_URL_PATH));
        $this->post('/auth-it/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'changed-password', 'password_confirmation' => 'changed-password'])->assertRedirect('/auth-it/login')->assertSessionHas('status');
        $this->assertGuest();
        $this->assertTrue(Hash::check('changed-password', $user->fresh()->password));
        $this->post('/auth-it/login', ['email' => $user->email, 'password' => 'changed-password'])->assertRedirect('/auth-it/posts');
    }
}
