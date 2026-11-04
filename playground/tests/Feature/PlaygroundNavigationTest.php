<?php

namespace Tests\Feature;

use App\Laraloop\Panels\Demo\AdminPanel;
use App\Laraloop\PlaygroundPanels;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Laraloop\Panels\PanelRegistry;
use Tests\TestCase;

class PlaygroundNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_demo_homes_and_groups_are_reachable_without_exposing_fixtures(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        $registry = app(PanelRegistry::class);
        $homes = ['/admin/posts', '/dashboard-demo/dashboard', '/search-demo/dashboard',
            '/notifications-demo/dashboard', '/operations-demo/posts', '/auth/posts',
            '/account-demo/account', '/account-custom/account'];
        foreach (PlaygroundPanels::demos() as $index => $class) {
            $panel = $registry->resolvePanel($class);
            $this->assertSame(url($homes[$index]), $panel->homeUrl());
            $this->assertSame(PlaygroundPanels::demos(), $panel->switchablePanels());
            $this->get(str_ends_with($homes[$index], '/account') ? $homes[$index].'/profile' : $homes[$index])->assertOk()->assertInertia(fn (Assert $page) => $page
                ->has('panel.switcher', 8)->where("panel.switcher.$index.url", null));
        }
        $this->get('/admin/posts')->assertInertia(fn (Assert $page) => $page
            ->has('panel.navigation', 5)
            ->where('panel.navigation.0.label', 'Content')->has('panel.navigation.0.items', 5)
            ->where('panel.navigation.1.label', 'Relations')->has('panel.navigation.1.items', 8)
            ->where('panel.navigation.2.label', 'Files and images')->has('panel.navigation.2.items', 3)
            ->where('panel.navigation.3.label', 'Form layouts')->has('panel.navigation.3.items', 8)
            ->where('panel.navigation.4.label', 'Detail presentation')->has('panel.navigation.4.items', 2));
        foreach (PlaygroundPanels::fixtures() as $class) {
            $panel = $registry->resolvePanel($class);
            $this->assertSame([AdminPanel::class, ...PlaygroundPanels::fixtures()], $panel->switchablePanels());
            $this->get($panel->homeUrl())->assertOk();
        }
    }

    public function test_fixture_registration_depends_on_environment(): void
    {
        foreach (['local' => 8, 'testing' => 11, 'browser-testing' => 12] as $environment => $count) {
            $this->app->instance('env', $environment);
            $registry = new PanelRegistry;
            (new AppServiceProvider($this->app))->boot($registry);
            $this->assertCount($count, $registry->all());
            foreach (PlaygroundPanels::fixtures() as $class) {
                $registry->resolvePanel($class);
            }
        }
        $this->app->instance('env', 'testing');
    }
}
