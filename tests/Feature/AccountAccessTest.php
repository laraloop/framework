<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Laraloop\Http\AuthorizePanel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AccountPanel;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\TestPanel;

class AccountAccessTest extends AccountTestCase
{
    public function test_opt_in_protected_routes_and_resource_free_shell(): void
    {
        $this->assertNull(TestPanel::make()->account());
        $this->get('/admin/account')->assertNotFound();
        $this->get('/personal/account')->assertRedirect('/personal/login');
        foreach (['profile', 'password', 'language'] as $form) {
            $this->patchJson('/personal/account/'.$form)->assertUnauthorized();
        }
        $user = $this->member();
        $user->panel = false;
        $this->actingAs($user, 'panel')->get('/personal/account')->assertForbidden();
        foreach (['profile', 'password', 'language'] as $form) {
            $this->patch('/personal/account/'.$form)->assertForbidden();
        }
        $user->panel = true;
        $this->get('/personal/account')->assertRedirect('/personal/account/profile');
        $this->page('/personal/account/profile')->assertOk()->assertJsonPath('component', 'Account')
            ->assertJsonPath('props.panel.navigation', [])->assertJsonPath('props.panel.account.url', '/personal/account')
            ->assertJsonMissingPath('props.resource')->assertJsonMissingPath('props.actions')->assertJsonMissingPath('props.links')
            ->assertJsonCount(2, 'props.accountNavigation');
        $this->page('/personal/login')->assertRedirect();
        Auth::guard('panel')->forgetUser();
        $this->page('/personal/login')->assertJsonMissingPath('props.panel.account')->assertJsonMissingPath('props.panel.navigation');
        $this->actingAs($user, 'web')->page('/admin/posts')->assertOk()->assertJsonPath('props.panel.account', null);
        AccountPanel::$definition = null;
        $this->actingAs($user, 'panel')->get('/personal/account')->assertNotFound();
        $this->patch('/personal/account/profile')->assertNotFound();
    }

    public function test_account_route_metadata_is_serializable_and_collision_is_conditional(): void
    {
        $routes = app('router')->getRoutes();
        foreach (['index', 'show', 'update'] as $operation) {
            $route = $routes->getByName('laraloop.tests:account.account.'.$operation);
            $this->assertContains(AuthorizePanel::class, $route->middleware());
            $this->assertSame(['_laraloop_panel' => 'tests:account'], $route->defaults);
            $route->prepareForSerialization();
            $this->assertSame($route->defaults, unserialize(serialize($route))->defaults);
        }
        $panel = new class extends TestPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('account')];
            }
        };
        (new PanelRegistry)->register($panel);
        $this->expectException(\InvalidArgumentException::class);
        (new PanelRegistry)->register(new class extends AccountPanel
        {
            public function resources(): array
            {
                return [PostResource::make()->routeSlug('account')];
            }
        });
    }
}
