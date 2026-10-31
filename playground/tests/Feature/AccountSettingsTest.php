<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_profile_override_uses_native_schema_and_keeps_other_defaults(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account-custom/account')->assertOk()->assertSee('Account');
        $this->patch('/account-custom/account/profile', ['name' => 'Updated editor', 'email' => $user->email, 'company' => 'Example company', 'can_access_panel' => false])->assertRedirect('/account-custom/account');
        $this->assertSame('Example company', $user->fresh()->company);
        $this->assertTrue($user->fresh()->can_access_panel);
        $this->patch('/account-custom/account/language', ['locale' => 'it'])->assertRedirect('/account-custom/account');
        $this->get('/account-custom/posts')->assertOk()->assertSee('lang="it"', false);
        $this->get('/account-demo/account')->assertOk()->assertSee('lang="en"', false);
    }
}
