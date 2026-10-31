<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Notifications\ResetPassword as HostResetPassword;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Laraloop\Auth\ResetPasswordNotification;
use Laraloop\Tests\AuthenticationTestCase;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\EnforceCsrf;
use PHPUnit\Framework\Attributes\DataProvider;

class PanelPasswordResetTest extends AuthenticationTestCase
{
    private function payload(string $token, array $overrides = []): array
    {
        return ['email' => 'editor@example.test', 'token' => $token, 'password' => 'new-password', 'password_confirmation' => 'new-password', ...$overrides];
    }

    public function test_real_broker_sends_panel_notification_without_mutating_host_callbacks(): void
    {
        Notification::fake();
        Event::fake([PasswordResetLinkSent::class, PasswordReset::class]);
        $user = $this->member();
        $callback = fn () => 'https://host.test/reset';
        $previous = HostResetPassword::$createUrlCallback;
        HostResetPassword::createUrlUsing($callback);
        try {
            $response = $this->post('http://attacker.test/auth-it/forgot-password', ['email' => $user->email, 'broker' => 'unknown']);
            $response->assertRedirect()->assertSessionHas('status');
            $notice = Notification::sent($user, ResetPasswordNotification::class)->sole();
            $this->assertSame('it', $notice->locale);
            $this->assertSame(15, $notice->expires);
            $this->assertStringStartsWith('http://localhost/auth-it/reset-password/', $notice->url);
            $this->assertStringContainsString('email=editor%40example.test', $notice->url);
            app()->setLocale('it');
            $mail = $notice->toMail($user);
            app()->setLocale('en');
            $this->assertSame('Reimposta la tua password', $mail->subject);
            $this->assertSame($notice->url, $mail->actionUrl);
            $this->assertContains('Questo link di recupero scade tra 15 minuti.', $mail->outroLines);
            $this->assertSame($callback, HostResetPassword::$createUrlCallback);
            Event::assertDispatchedTimes(PasswordResetLinkSent::class, 1);
            $token = basename(parse_url($notice->url, PHP_URL_PATH));
            $this->post('/auth-it/reset-password', $this->payload($token))->assertRedirect('/auth-it/login');
            Event::assertDispatchedTimes(PasswordReset::class, 1);
            $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
            $this->assertNotSame('old-token', $user->fresh()->remember_token);
            $this->assertDatabaseCount('password_reset_tokens', 0);
            $this->assertGuest('panel');
            $this->post('/auth-it/login', ['email' => $user->email, 'password' => 'new-password'])->assertRedirect('/auth-it/posts');
        } finally {
            HostResetPassword::$createUrlCallback = $previous;
        }
    }

    #[DataProvider('defaultBrokerExpiry')]
    public function test_notification_expiry_matches_native_broker_default(array $expiry): void
    {
        Notification::fake();
        $configuration = config('auth.passwords.members');
        unset($configuration['expire']);
        config(['auth.passwords.members' => [...$configuration, ...$expiry]]);
        $user = $this->member();

        $this->post('/auth/forgot-password', ['email' => $user->email])->assertRedirect()->assertSessionHas('status');
        $notice = Notification::sent($user, ResetPasswordNotification::class)->sole();
        $this->assertSame(60, $notice->expires);
        $token = basename(parse_url($notice->url, PHP_URL_PATH));
        $this->travel(59)->minutes();
        $this->assertTrue(Password::broker('members')->tokenExists($user, $token));
        $this->travel(2)->minutes();
        $this->assertFalse(Password::broker('members')->tokenExists($user, $token));
    }

    public static function defaultBrokerExpiry(): array
    {
        return ['missing expiry' => [[]], 'null expiry' => [['expire' => null]]];
    }

    public function test_complete_password_email_renders_in_panel_locale_and_restores_host_locale(): void
    {
        $transport = $this->arrayMailTransport();
        $user = $this->member();
        app()->setLocale('fr');
        $cases = [
            '/auth-it' => [
                'subject' => 'Reimposta la tua password',
                'lines' => [
                    'Ciao!',
                    'Abbiamo ricevuto una richiesta di reimpostazione della password per il tuo account.',
                    'Questo link di recupero scade tra 15 minuti.',
                    'Se non hai richiesto la reimpostazione della password, non occorre fare altro.',
                    'Saluti, '.config('app.name'),
                    'Se non riesci a fare clic sul pulsante "Reimposta password", copia e incolla l’URL qui sotto nel tuo browser:',
                    'Tutti i diritti riservati.',
                ],
            ],
            '/auth' => [
                'subject' => 'Reset your password',
                'lines' => [
                    'Hello!',
                    'We received a password reset request for your account.',
                    'This password reset link expires in 15 minutes.',
                    'If you did not request a password reset, no further action is required.',
                    'Regards, '.config('app.name'),
                    'If you\'re having trouble clicking the "Reset password" button, copy and paste the URL below into your web browser:',
                    'All rights reserved.',
                ],
            ],
        ];
        foreach ($cases as $path => $expected) {
            $this->post($path.'/forgot-password', ['email' => $user->email])->assertRedirect()->assertSessionHas('status');
            $email = $transport->messages()->sole()->getOriginalMessage();
            $this->assertSame($expected['subject'], $email->getSubject());
            foreach ([$email->getHtmlBody(), $email->getTextBody()] as $body) {
                $text = preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5));
                foreach ($expected['lines'] as $line) {
                    $this->assertStringContainsString($line, $text);
                }
                $this->assertStringContainsString('http://localhost'.$path.'/reset-password/', $body);
            }
            $this->assertSame('fr', app()->getLocale());
            $this->assertSame('fr', app('translator')->getLocale());
            $transport->flush();
            $this->travel(61)->seconds();
        }
    }

    public function test_host_json_catalog_overrides_native_password_mail_strings(): void
    {
        app('translator')->getLoader()->addPath(__DIR__.'/../Fixtures/auth-mail-lang');
        $transport = $this->arrayMailTransport();
        $user = $this->member();

        $this->post('/auth-it/forgot-password', ['email' => $user->email])->assertRedirect()->assertSessionHas('status');
        $email = $transport->messages()->sole()->getOriginalMessage();
        $this->assertSame('Reimposta la tua password', $email->getSubject());
        foreach ([$email->getHtmlBody(), $email->getTextBody()] as $body) {
            $text = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5);
            $this->assertStringContainsString('Assistenza host per "Reimposta password":', $text);
            $this->assertStringContainsString('Diritti riservati all’host.', $text);
            $this->assertStringContainsString('Questo link di recupero scade tra 15 minuti.', $text);
            $this->assertStringNotContainsString('Tutti i diritti riservati.', $text);
        }
        $this->assertSame('en', app()->getLocale());
    }

    private function arrayMailTransport(): ArrayTransport
    {
        config([
            'mail.default' => 'array',
            'mail.mailers.array' => ['transport' => 'array'],
            'mail.from.address' => 'sender@example.test',
            'mail.from.name' => 'Test application',
        ]);

        return Mail::mailer('array')->getSymfonyTransport();
    }

    public function test_notification_failure_is_not_presented_as_success(): void
    {
        $this->member();
        Event::fake([PasswordResetLinkSent::class]);
        Notification::partialMock()->shouldReceive('send')->once()->andThrow(new \RuntimeException('Transport unavailable'));
        $this->withoutExceptionHandling();
        try {
            $this->post('/auth/forgot-password', ['email' => 'editor@example.test']);
            $this->fail('Notification exception must propagate.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Transport unavailable', $exception->getMessage());
        }
        $this->assertNull(session('status'));
        Event::assertNotDispatched(PasswordResetLinkSent::class);
    }

    public function test_unknown_and_throttled_accounts_have_identical_confirmation(): void
    {
        Notification::fake();
        $user = $this->member();
        $this->post('/auth/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $status = session('status');
        $this->post('/auth/forgot-password', ['email' => $user->email])->assertSessionHas('status', $status);
        $this->post('/auth/forgot-password', ['email' => 'missing@example.test'])->assertSessionHas('status', $status);
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_validation_defaults_and_bad_tokens_never_save_or_flash_passwords(): void
    {
        $user = $this->member();
        $token = Password::broker('members')->createToken($user);
        $previous = PasswordRule::$defaultCallback;
        PasswordRule::defaults(fn () => PasswordRule::min(20));
        try {
            $this->post('/auth/reset-password', $this->payload($token))->assertSessionHasErrors('password');
        } finally {
            PasswordRule::$defaultCallback = $previous;
        }
        $this->from('/auth/reset-password/'.$token)->post('/auth/reset-password', $this->payload($token, ['password_confirmation' => 'different']))
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
        $this->post('/auth/reset-password', $this->payload('wrong'))->assertSessionHasErrors('auth');
        $other = AuthenticationUser::create(['email' => 'other@example.test', 'password' => Hash::make('original')]);
        $this->post('/auth/reset-password', $this->payload($token, ['email' => $other->email]))->assertSessionHasErrors('auth');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertTrue(Hash::check('original', $other->fresh()->password));
        $this->assertTrue(Password::broker('members')->tokenExists($user, $token));
    }

    public function test_expired_and_consumed_tokens_are_rejected(): void
    {
        $user = $this->member();
        $token = Password::broker('members')->createToken($user);
        $this->travel(16)->minutes();
        $this->post('/auth/reset-password', $this->payload($token))->assertSessionHasErrors('auth');
        $token = Password::broker('members')->createToken($user);
        $this->post('/auth/reset-password', $this->payload($token))->assertRedirect('/auth/login');
        $this->post('/auth/reset-password', $this->payload($token, ['password' => 'another-password', 'password_confirmation' => 'another-password']))->assertSessionHasErrors('auth');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_failed_save_does_not_consume_token_or_dispatch_success(): void
    {
        Event::fake([PasswordReset::class]);
        $user = $this->member();
        $token = Password::broker('members')->createToken($user);
        AuthenticationUser::$rejectSave = true;
        $this->withoutExceptionHandling();
        try {
            $this->post('/auth/reset-password', $this->payload($token));
            $this->fail('Failed save must propagate.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('could not be saved', $exception->getMessage());
        } finally {
            AuthenticationUser::$rejectSave = false;
        }
        $this->assertTrue(Password::broker('members')->tokenExists($user, $token));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        Event::assertNotDispatched(PasswordReset::class);
    }

    public function test_reset_without_package_login_returns_to_host_and_never_logs_in(): void
    {
        AuthenticationException::redirectUsing(fn () => '/host-login');
        $user = $this->member();
        $token = Password::broker('members')->createToken($user);
        $this->page('/host/reset-password/'.$token.'?email=editor%40example.test')->assertOk()->assertJsonPath('props.links.login', '/host-login');
        $this->post('/host/reset-password', $this->payload($token))->assertRedirect('/host-login')->assertSessionHas('status');
        $this->assertGuest('web');
        $this->assertGuest('panel');
        $this->actingAs($user, 'web')->get('/host/forgot-password')->assertRedirect('/host-login');
    }

    public function test_password_routes_enforce_csrf_and_share_http_limits_by_broker(): void
    {
        $this->app->bind(PreventRequestForgery::class, EnforceCsrf::class);
        $this->get('/auth/login');
        $this->post('/auth/forgot-password', [])->assertStatus(419);
        $this->post('/auth/reset-password', [])->assertStatus(419);
        foreach (['forgot-password', 'reset-password'] as $operation) {
            foreach (range(1, 5) as $i) {
                $this->post('/auth/'.$operation, ['_token' => session()->token(), 'email' => 'missing@example.test'])->assertHeaderMissing('Retry-After');
            }
            $this->from('/auth-it/'.$operation)->post('/auth-it/'.$operation, ['_token' => session()->token(), 'email' => 'missing@example.test'])
                ->assertRedirect('/auth-it/'.$operation)->assertHeader('Retry-After')->assertSessionHasErrors('auth');
        }
    }
}
