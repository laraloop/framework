<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\PasswordForm;
use Laraloop\Forms\Fields\Password as PasswordField;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AccountPanel;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\CustomPasswordUser;
use Laraloop\Tests\Fixtures\EnforceCsrf;

class AccountPasswordTest extends AccountTestCase
{
    private function payload(array $overrides = []): array
    {
        return ['current_password' => 'password', 'password' => 'changed-password', 'password_confirmation' => 'changed-password', ...$overrides];
    }

    public function test_command_keeps_mandatory_validation_and_applies_host_schema_rules(): void
    {
        $user = $this->member();
        $webUser = AuthenticationUser::create(['email' => 'web@example.test', 'password' => Hash::make('web-password')]);
        $this->actingAs($webUser, 'web')->actingAs($user, 'panel');
        AccountPanel::$definition = new class extends Account
        {
            public function forms(FormContext $context): array
            {
                return [PasswordForm::make()->form(Form::make()->schema([PasswordField::make('password')->rules(['min:18']), Text::make('company')->rules(['required'])]))];
            }
        };
        $this->from('/personal/account')->patch('/personal/account/password', $this->payload(['current_password' => 'web-password', 'guard' => 'web']))
            ->assertSessionHasErrors(['current_password'], errorBag: 'laraloopAccount');
        $this->patch('/personal/account/password', $this->payload(['password_confirmation' => 'different']))
            ->assertSessionHasErrors(['password'], errorBag: 'laraloopAccount');
        $this->patch('/personal/account/password', [])->assertSessionHasErrors(['current_password', 'password', 'password_confirmation'], errorBag: 'laraloopAccount');
        $previous = PasswordRule::$defaultCallback;
        PasswordRule::defaults(fn () => PasswordRule::min(25));
        try {
            $this->patch('/personal/account/password', $this->payload(['company' => 'not persisted']))->assertSessionHasErrors(['password'], errorBag: 'laraloopAccount');
        } finally {
            PasswordRule::$defaultCallback = $previous;
        }
        $this->patch('/personal/account/password', $this->payload())
            ->assertSessionHasErrors(['password', 'company'], errorBag: 'laraloopAccount')
            ->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->patch('/personal/account/password', $this->payload(['password' => 'long-enough-new-password', 'password_confirmation' => 'long-enough-new-password', 'company' => 'not persisted']))->assertRedirect('/personal/account/password');
        $this->assertNull($user->fresh()->company);
        $this->assertTrue(Hash::check('long-enough-new-password', $user->fresh()->password));
        $this->assertTrue(Hash::check('web-password', $webUser->fresh()->password));
    }

    public function test_non_string_current_password_is_validation_without_password_change_effects(): void
    {
        $user = $this->member();
        $attributes = $user->fresh()->getAttributes();
        $token = Password::broker('members')->createToken($user);
        Event::fake([PasswordReset::class]);

        $this->actingAs($user, 'panel')->from('/personal/account')
            ->patch('/personal/account/password', $this->payload(['current_password' => ['invalid-array']]))
            ->assertRedirect('/personal/account/password')
            ->assertSessionHasErrors(['current_password'], errorBag: 'laraloopAccount')
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertSame($attributes, $user->fresh()->getAttributes());
        $this->assertTrue(Password::broker('members')->tokenExists($user, $token));
        $this->assertEmpty(Inertia::getFlashed());
        Event::assertNotDispatched(PasswordReset::class);
    }

    public function test_custom_credential_attribute_and_only_panel_broker_token_are_changed(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('credential')->nullable());
        Schema::create('other_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        config(['auth.passwords.other' => ['provider' => 'users', 'table' => 'other_tokens', 'expire' => 60, 'throttle' => 60]]);
        $user = CustomPasswordUser::create(['email' => 'editor@example.test', 'password' => Hash::make('unused-password'), 'credential' => Hash::make('password')]);
        $token = Password::broker('members')->createToken($user);
        $otherToken = Password::broker('other')->createToken($user);
        Event::fake([PasswordReset::class]);
        $this->actingAs($user, 'panel')->patch('/personal/account/password', $this->payload(['broker' => 'other', 'name' => 'do not save']))->assertRedirect('/personal/account/password');
        $this->assertTrue(Hash::check('changed-password', $user->fresh()->credential));
        $this->assertTrue(Hash::check('unused-password', $user->fresh()->password));
        $this->assertSame('Editor', $user->fresh()->name);
        $this->assertFalse(Password::broker('members')->tokenExists($user, $token));
        $this->assertTrue(Password::broker('other')->tokenExists($user, $otherToken));
        $this->assertArrayNotHasKey('current_password', $user->getAttributes());
        $this->assertArrayNotHasKey('password_confirmation', $user->getAttributes());
        Event::assertNotDispatched(PasswordReset::class);
        $page = $this->page('/personal/account/password')->assertOk()->assertJsonPath('props.accountForm.form.values', ['current_password' => '', 'password' => '', 'password_confirmation' => '']);
        $this->assertStringNotContainsString($user->credential, $page->getContent());
        $this->assertStringNotContainsString('changed-password', $page->getContent());
    }

    public function test_cancelled_password_save_keeps_hash_and_token_and_has_no_success(): void
    {
        $user = $this->member();
        $token = Password::broker('members')->createToken($user);
        AuthenticationUser::$rejectSave = true;
        $this->actingAs($user, 'panel')->patch('/personal/account/password', $this->payload())->assertServerError();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertTrue(Password::broker('members')->tokenExists($user, $token));
        $this->assertEmpty(Inertia::getFlashed());
    }

    public function test_account_patch_routes_enforce_real_csrf(): void
    {
        $this->app->bind(PreventRequestForgery::class, EnforceCsrf::class);
        $this->actingAs($this->member(), 'panel')->get('/personal/account/password')->assertOk();
        foreach (['profile', 'password', 'language'] as $operation) {
            $this->patch('/personal/account/'.$operation, $this->payload())->assertStatus(419);
        }
        $this->patch('/personal/account/password', $this->payload(['_token' => session()->token()]))->assertRedirect('/personal/account/password');
    }

    public function test_native_authenticate_session_keeps_current_session_after_password_change(): void
    {
        foreach (['show', 'update'] as $operation) {
            app('router')->getRoutes()->getByName('laraloop.tests:account.account.'.$operation)->middleware(AuthenticateSession::class);
        }
        $user = $this->member();
        $this->post('/personal/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        Auth::forgetGuards();
        $this->get('/personal/account/password')->assertOk();
        $previous = session('password_hash_panel');
        $this->assertNotEmpty($previous);
        $this->patch('/personal/account/password', $this->payload())->assertRedirect('/personal/account/password');
        $this->assertNotSame($previous, session('password_hash_panel'));
        Auth::forgetGuards();
        $this->get('/personal/account/password')->assertOk();
        $this->assertAuthenticatedAs($user, 'panel');
    }
}
