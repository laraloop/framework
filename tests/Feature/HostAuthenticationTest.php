<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Laraloop\Tests\AuthenticationTestCase;

class HostAuthenticationTest extends AuthenticationTestCase
{
    public function test_explicit_host_urls_take_precedence_without_registering_package_login(): void
    {
        config(['test.host_login' => '/host-sign-in', 'test.host_logout' => '/host-sign-out']);
        AuthenticationException::redirectUsing(fn () => '/callback-login');
        $this->get('/host/posts')->assertRedirect('/host-sign-in');
        $this->assertFalse(app('router')->has('laraloop.tests:host.auth.login'));
        $this->assertFalse(app('router')->has('laraloop.tests:host.auth.logout'));
        $this->actingAs($this->member(), 'web');
        $this->page('/host/posts')->assertJsonPath('props.panel.logout.url', '/host-sign-out');
    }

    public function test_guest_callback_is_preserved_and_absent_redirect_does_not_invent_login(): void
    {
        AuthenticationException::redirectUsing(fn () => '/callback-login');
        $this->get('/host/posts')->assertRedirect('/callback-login');
        AuthenticationException::redirectUsing(fn () => null);
        $this->get('/host/posts')->assertUnauthorized();
        $this->get('/admin/posts')->assertUnauthorized();
        $this->actingAs($this->member(), 'web');
        $this->page('/host/posts')->assertJsonPath('props.panel.logout', null);
    }

    public function test_guard_sharing_is_explicit_and_permission_is_separate(): void
    {
        config(['test.host_login' => '/host-sign-in']);
        $this->actingAs($this->member(), 'panel');
        $this->get('/auth-it/login')->assertRedirect('/auth-it/posts');
        $this->get('/host/posts')->assertRedirect('/host-sign-in');
        Auth::guard('web')->setUser($this->user(['panel' => false]));
        $this->get('/host/posts')->assertForbidden();
    }

    public function test_recovery_requires_a_destination_before_issuing_tokens(): void
    {
        AuthenticationException::redirectUsing(fn () => null);
        Notification::fake();
        $this->member();
        $this->withoutExceptionHandling();
        try {
            $this->post('/host/forgot-password', ['email' => 'editor@example.test']);
            $this->fail('Missing destination must be rejected.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('login destination', $exception->getMessage());
        }
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
}
