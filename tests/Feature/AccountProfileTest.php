<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\VerifiedAccountUser;

class AccountProfileTest extends AccountTestCase
{
    public function test_guard_identity_and_declared_fields_control_updates(): void
    {
        $panelUser = $this->member();
        $webUser = AuthenticationUser::create(['email' => 'web@example.test', 'password' => $panelUser->password]);
        $this->actingAs($webUser, 'web')->actingAs($panelUser, 'panel');
        $this->patch('/personal/account/profile', ['name' => 'Panel editor', 'email' => $panelUser->email, 'user_id' => $webUser->id, 'guard' => 'web', 'company' => 'Undeclared', 'password' => 'do-not-save'])
            ->assertRedirect('/personal/account/profile');
        $this->assertSame('Panel editor', $panelUser->fresh()->name);
        $this->assertSame('Editor', $webUser->fresh()->name);
        $this->assertNull($panelUser->fresh()->company);
        $this->assertSame($webUser->password, $panelUser->fresh()->password);
        $this->patch('/personal-custom/account/profile', ['name' => 'Web editor', 'email' => $webUser->email, 'company' => 'Host company', 'id' => $panelUser->id])
            ->assertRedirect('/personal-custom/account/profile');
        $this->assertSame('Host company', $webUser->fresh()->company);
        $this->page('/personal-custom/account/profile')->assertJsonPath('props.accountForm.form.values.company', 'Host company');
    }

    public function test_profile_validates_all_fields_before_filling(): void
    {
        $user = $this->member();
        AuthenticationUser::create(['email' => 'taken@example.test', 'password' => $user->password]);
        $this->actingAs($user, 'panel')->from('/personal/account')
            ->patch('/personal/account/profile', ['name' => 'Never saved', 'email' => 'taken@example.test'])
            ->assertSessionHasErrors(['email'], errorBag: 'laraloopAccount');
        $this->assertSame('Editor', $user->fresh()->name);
        $this->patch('/personal/account/profile', ['name' => '', 'email' => 'invalid'])
            ->assertSessionHasErrors(['name', 'email'], errorBag: 'laraloopAccount');
        $this->patch('/personal/account/profile', ['name' => str_repeat('a', 256), 'email' => $user->email])
            ->assertSessionHasErrors(['name'], errorBag: 'laraloopAccount');
    }

    public function test_changed_verified_email_saves_once_then_sends_native_verification(): void
    {
        Notification::fake();
        Route::get('/verification/{id}/{hash}', fn () => 'Verified')->name('verification.verify');
        $user = VerifiedAccountUser::create(['email' => 'verified@example.test', 'password' => 'irrelevant-hash', 'email_verified_at' => now()]);
        $saves = 0;
        VerifiedAccountUser::saved(function () use (&$saves) {
            $saves++;
        });
        $this->actingAs($user, 'panel')->patch('/personal/account/profile', ['name' => 'Changed', 'email' => 'new@example.test'])->assertRedirect('/personal/account/profile');
        $this->assertSame(1, $saves);
        $this->assertSame('Changed', $user->fresh()->name);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class, function ($notification, $channels, $notifiable) use ($user) {
            $this->assertSame('new@example.test', $notifiable->routeNotificationFor('mail'));
            $url = $notification->toMail($notifiable)->actionUrl;
            $this->assertStringContainsString('/verification/'.$user->id.'/'.sha1('new@example.test'), $url);
            $this->assertTrue(URL::hasValidSignature(Request::create($url)));

            return $channels === ['mail'];
        });
        Notification::fake();
        $this->patch('/personal/account/profile', ['name' => 'Again', 'email' => 'new@example.test'])->assertRedirect();
        Notification::assertNothingSent();
        $ordinary = $this->member();
        $this->actingAs($ordinary, 'panel')->patch('/personal/account/profile', ['name' => 'Ordinary', 'email' => 'ordinary@example.test'])->assertRedirect();
        Notification::assertNothingSent();
    }

    public function test_cancelled_profile_save_never_notifies_or_confirms(): void
    {
        Notification::fake();
        $user = VerifiedAccountUser::create(['email' => 'verified@example.test', 'password' => 'irrelevant-hash', 'email_verified_at' => now()]);
        AuthenticationUser::$rejectSave = true;
        $this->actingAs($user, 'panel')->patch('/personal/account/profile', ['name' => 'Never saved', 'email' => 'new@example.test'])->assertServerError();
        $this->assertSame('verified@example.test', $user->fresh()->email);
        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNothingSent();
        $this->assertEmpty(Inertia::getFlashed());
    }
}
