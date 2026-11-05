<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\CompiledRouteCollection;
use Illuminate\Routing\RouteCollection;
use Laraloop\LaraloopServiceProvider;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\Fixtures\PanelRoutesProvider;
use Orchestra\Testbench\TestCase;

class PanelRoutesTest extends TestCase
{
    private string $bootstrap;

    protected function setUp(): void
    {
        $this->bootstrap = sys_get_temp_dir().'/laraloop-routes-'.bin2hex(random_bytes(8));
        mkdir($this->bootstrap.'/cache', 0700, true);
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        @unlink($this->bootstrap.'/cache/routes-v7.php');
        rmdir($this->bootstrap.'/cache');
        rmdir($this->bootstrap);
    }

    protected function getPackageProviders($app): array
    {
        return [RouteServiceProvider::class, LaraloopServiceProvider::class, PanelRoutesProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app->useBootstrapPath($this->bootstrap);
    }

    public function test_route_catalog_and_resolution_survive_a_cached_boot_with_host_registration(): void
    {
        $this->assertFalse($this->app->routesAreCached());
        $catalog = $this->catalog();
        $expected = json_decode(file_get_contents(__DIR__.'/../Fixtures/panel-routes.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($expected, $catalog);
        $this->assertResolution();
        $boots = PanelRoutesProvider::$boots;
        $routes = new RouteCollection;
        foreach ($this->app['router']->getRoutes() as $route) {
            if (str_starts_with($route->getName() ?? '', 'laraloop.')) {
                $route->prepareForSerialization();
                $routes->add($route);
            }
        }
        file_put_contents($this->app->getCachedRoutesPath(), '<?php app("router")->setCompiledRoutes('.var_export($routes->compile(), true).');');

        // A new application boots through Laravel's cached-route loader, not the old router.
        $oldApp = $this->app;
        $this->refreshApplication();
        $this->assertNotSame($oldApp, $this->app);
        $this->assertTrue($this->app->routesAreCached());
        $this->assertInstanceOf(CompiledRouteCollection::class, $this->app['router']->getRoutes());
        $this->assertSame($boots + 1, PanelRoutesProvider::$boots);
        $this->assertSame('routes', $this->app->make(PanelRegistry::class)->get('routes')->key());
        $this->assertSame($expected, $this->catalog());
        $this->assertResolution();
    }

    private function catalog(): array
    {
        $catalog = [];
        foreach ($this->app['router']->getRoutes() as $route) {
            if (str_starts_with($route->getName() ?? '', 'laraloop.')) {
                $catalog[] = [$route->methods(), $route->uri(), $route->getName(), $route->getActionName(), $route->defaults, $route->middleware()];
            }
        }

        return $catalog;
    }

    private function assertResolution(): void
    {
        foreach ([
            ['GET', '/routes/posts/create', 'laraloop.21625013764b296bbd81d0fc4e528d0cc3a74f4f.create'],
            ['GET', '/routes/posts/_actions/run/form', 'laraloop.21625013764b296bbd81d0fc4e528d0cc3a74f4f.actions.form'],
            ['GET', '/routes/posts/1/comments/create', 'laraloop.21625013764b296bbd81d0fc4e528d0cc3a74f4f.relation.create'],
            ['GET', '/routes/posts/1/comments/_fields/owner/options', 'laraloop.21625013764b296bbd81d0fc4e528d0cc3a74f4f.relation.fields.options'],
            ['GET', '/routes/notifications/unread-count', 'laraloop.routes.notifications.unread-count'],
            ['GET', '/routes/notifications/operations/1', 'laraloop.routes.notifications.operations.show'],
            ['POST', '/routes/logout', 'laraloop.routes.auth.logout'],
        ] as [$method, $url, $name]) {
            $route = $this->app['router']->getRoutes()->match(Request::create($url, $method));
            $this->assertSame($name, $route->getName());
        }
        $bare = array_values(array_filter($this->catalog(), fn ($route) => $route[4]['_laraloop_panel'] === 'bare'));
        $this->assertCount(1, $bare);
        $this->assertSame('bare/_search', $bare[0][1]);
    }
}
