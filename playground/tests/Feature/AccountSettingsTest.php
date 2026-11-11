<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_host_collection_uses_native_schema_and_explicit_work_save(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['company' => 'Initial company']);
        $this->actingAs($user)->get('/account-custom/account')->assertRedirect('/account-custom/account/profile');
        $this->get('/account-custom/account/profile')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('accountNavigation.1.key', 'work')->where('accountNavigation.4.key', 'appearance')->has('accountNavigation', 5)
            ->where('accountForm.form.maxWidth', 640)->where('accountForm.form.schema.0.kind', 'tabs')
            ->where('accountForm.form.schema.0.schema.1.key', 'contact'));
        $this->patch('/account-custom/account/profile', ['name' => 'Updated editor', 'email' => $user->email, 'company' => 'Not from profile', 'can_access_panel' => false])->assertRedirect('/account-custom/account/profile');
        $this->assertSame('Initial company', $user->fresh()->company);
        $this->assertTrue($user->fresh()->can_access_panel);
        $this->patch('/account-custom/account/work', ['company' => str_repeat('a', 256)])->assertSessionHasErrors(['company'], errorBag: 'laraloopAccount');
        $this->assertSame('Initial company', $user->fresh()->company);
        $this->patch('/account-custom/account/work', ['company' => 'Example company', 'name' => 'Not from work'])->assertRedirect('/account-custom/account/work');
        $this->assertSame('Example company', $user->fresh()->company);
        $this->assertSame('Updated editor', $user->fresh()->name);
        $this->patch('/account-custom/account/work', [])->assertRedirect('/account-custom/account/work');
        $this->assertSame('Example company', $user->fresh()->company);
        $this->get('/account-custom/account/work')->assertInertia(fn (Assert $page) => $page
            ->where('accountForm.form.maxWidth', null)->where('accountForm.form.values.company', 'Example company'));
        $this->patch('/account-custom/account/work', ['company' => null])->assertRedirect('/account-custom/account/work');
        $this->assertNull($user->fresh()->company);
        $this->patch('/account-custom/account/language', ['locale' => 'it'])->assertRedirect('/account-custom/account/language');
        $this->get('/account-custom/posts')->assertOk()->assertSee('lang="it"', false);
        $this->get('/account-demo/account/profile')->assertOk()->assertSee('lang="en"', false);
    }
}
