<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laraloop\Http\AuthorizePanel;
use Laraloop\Http\ResolvePanel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\AuthenticationTestCase;
use Laraloop\Tests\Fixtures\AuthenticationPanel;
use Laraloop\Tests\Fixtures\EnforceCsrf;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\TestPanel;

class PanelAuthenticationTest extends AuthenticationTestCase
{
    public function test_guest_pages_are_minimal_and_all_resource_routes_remain_protected(): void
    {
        $this->page('/auth/login')->assertOk()->assertJsonPath('component', 'Auth/Login')
            ->assertJsonMissingPath('props.resource')->assertJsonMissingPath('props.panel.navigation')
            ->assertJsonMissingPath('props.actions')->assertJsonMissingPath('props.panel.logout');
        $this->get('/auth/posts')->assertRedirect('/auth/login');
        foreach (app('router')->getRoutes() as $route) {
            if (isset($route->defaults['_laraloop_resource'])) {
                $this->assertContains(AuthorizePanel::class, $route->middleware());
            }
        }
        foreach (['/auth/posts', '/auth/posts/_actions/run/form', '/auth/posts/_fields/owner/options', '/auth/posts/1/comments', '/auth/posts/1/comments/_actions/run/form'] as $url) {
            $this->getJson($url)->assertUnauthorized();
            $this->actingAs($this->user(['panel' => false]), 'panel')->getJson($url)->assertForbidden();
            Auth::guard('panel')->forgetUser();
        }
    }

    public function test_login_uses_its_guard_regenerates_session_and_returns_to_intended(): void
    {
        $user = $this->member();
        $this->get('/auth/posts/create')->assertRedirect('/auth/login');
        $session = session()->getId();
        $this->post('/auth/login', ['email' => $user->email, 'password' => 'password', 'redirect' => 'https://evil.test', 'guard' => 'web'])
            ->assertRedirect('/auth/posts/create');
        $this->assertNotSame($session, session()->getId());
        $this->assertAuthenticatedAs($user, 'panel');
        $this->assertGuest('web');
        $this->assertSame('web', Auth::getDefaultDriver());
        $this->assertSame('en', app()->getLocale());
    }

    public function test_invalid_credentials_validation_and_passwords_are_not_flashed(): void
    {
        $this->member();
        $this->from('/auth/login')->post('/auth/login', ['email' => 'editor@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors('auth')->assertSessionHasInput('email', 'editor@example.test')
            ->assertSessionMissing('_old_input.password');
        $this->post('/auth/login', ['email' => ['malformed'], 'password' => []])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest('panel');
    }

    public function test_foreign_intended_is_discarded_and_local_other_panel_is_allowed(): void
    {
        $user = $this->member();
        foreach (['https://evil.test/x', '//evil.test', '/\\evil.test', 'https://localhost.evil.test', "\n//evil.test"] as $url) {
            $this->withSession(['url.intended' => $url])->post('/auth/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/auth/posts');
            $this->post('/auth/logout');
        }
        $this->travel(61)->seconds();
        $this->withSession(['url.intended' => url('/other/posts')])->post('/auth/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/other/posts');
    }

    public function test_existing_identity_and_revoked_access_do_not_block_logout(): void
    {
        $user = $this->member();
        $this->actingAs($user, 'panel')->post('/auth/login', [])->assertRedirect('/auth/posts');
        $this->get('/auth/logout')->assertStatus(405);
        $this->assertAuthenticated('panel');
        Gate::define('accessLaraloopPanel', fn () => false);
        $this->get('/auth/login')->assertForbidden();
        $this->get('/auth/posts')->assertForbidden();
        $csrf = session()->token();
        $this->withSession(['private' => 'value'])->post('/auth/logout')->assertRedirect('/auth/login');
        $this->assertGuest('panel');
        $this->assertNotSame($csrf, session()->token());
        $this->assertNull(session('private'));
    }

    public function test_context_restores_after_denial_and_auth_has_a_distinct_version(): void
    {
        $this->page('/auth-it/login')->assertJsonPath('props.localization.locale', 'it');
        $this->assertSame('en', app()->getLocale());
        $this->assertSame('web', Auth::getDefaultDriver());
        $authVersion = $this->page('/auth/login')->json('version');
        $this->actingAs($this->member(), 'panel')->get('/auth/posts', ['X-Inertia' => 'true', 'X-Inertia-Version' => $authVersion])->assertStatus(409)->assertHeader('X-Inertia-Location');
    }

    public function test_rate_limit_is_shared_between_panels_and_preserves_normal_form_errors(): void
    {
        foreach (range(1, 5) as $i) {
            $this->from('/auth/login')->post('/auth/login', ['email' => 'NO@example.test', 'password' => 'wrong'])->assertSessionHasErrors('auth');
        }
        $this->from('/auth-it/login')->post('/auth-it/login', ['email' => 'no@example.test', 'password' => 'wrong'])
            ->assertRedirect('/auth-it/login')->assertHeader('Retry-After')->assertSessionHasErrors('auth');
        $this->assertStringContainsString('Troppi tentativi', session('errors')->first('auth'));
        $this->travel(61)->seconds();
        $this->post('/auth/login', ['email' => 'no@example.test', 'password' => 'wrong'])->assertHeaderMissing('Retry-After');
    }

    public function test_csrf_runs_for_login_and_logout(): void
    {
        // Laravel normally bypasses CSRF while testing; replace only that bypass.
        $this->app->bind(PreventRequestForgery::class, EnforceCsrf::class);
        $this->get('/auth/login')->assertOk();
        $this->post('/auth/login', [])->assertStatus(419);
        $this->post('/auth/logout', [])->assertStatus(419);
        $this->post('/auth/login', ['_token' => session()->token()])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_context_is_restored_even_when_panel_locale_resolution_throws(): void
    {
        $panels = new PanelRegistry;
        $panels->register(new class extends AuthenticationPanel
        {
            public function locale(): string
            {
                throw new \RuntimeException('Locale unavailable');
            }
        });
        $request = Request::create('/auth/login');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
        try {
            (new ResolvePanel($panels))->handle($request, fn () => response('unreachable'));
            $this->fail('Locale failure must propagate.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Locale unavailable', $exception->getMessage());
        }
        $this->assertSame('web', Auth::getDefaultDriver());
        $this->assertSame('en', app()->getLocale());
    }

    public function test_configuration_defaults_and_reserved_paths(): void
    {
        $panel = TestPanel::make();
        $this->assertFalse($panel->hasLogin());
        $this->assertFalse($panel->hasPasswordReset());
        $this->assertNull($panel->loginUrl());
        $this->assertNull($panel->logoutUrl());
        config(['auth.defaults.passwords' => 'default-broker']);
        $this->assertSame('default-broker', $panel->passwordBroker());
        $this->assertSame('members', AuthenticationPanel::make()->passwordBroker());
        $this->expectException(\InvalidArgumentException::class);
        (new PanelRegistry)->register(new class extends AuthenticationPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('login')];
            }
        });
    }
}
