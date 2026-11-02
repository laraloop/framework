<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Translation\Translator;
use Laraloop\Http\PanelPageData;
use Laraloop\Navigation\NavigationItem as Item;
use Laraloop\Navigation\NavigationSection as Section;
use Laraloop\Navigation\PanelNavigation;
use Laraloop\Navigation\PanelSwitcher;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\Fixtures\NavigationPanel;
use Laraloop\Tests\Fixtures\NavigationResource;
use Laraloop\Tests\Fixtures\NavigationTargetPanel;
use Laraloop\Tests\Fixtures\PanelNavigationProvider;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\TestPanel;
use Laraloop\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class PanelNavigationTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), PanelNavigationProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        NavigationPanel::$nodes = NavigationPanel::$targets = [];
        NavigationPanel::$panelIcon = 'laraloop:layout-panel-left';
        NavigationTargetPanel::$failHome = false;
        NavigationTargetPanel::$homeContext = [];
        config(['auth.guards.staff' => ['driver' => 'session', 'provider' => 'users']]);
    }

    public function test_defaults_are_authorized_without_record_queries_or_crud_definitions(): void
    {
        $this->actingAs($this->user());
        DB::enableQueryLog();
        $this->page('/navigation/dashboard')->assertOk()
            ->assertJsonPath('props.panel.icon', 'laraloop:layout-panel-left')
            ->assertJsonPath('props.panel.navigation.0.kind', 'page')
            ->assertJsonPath('props.panel.navigation.0.key', 'laraloop:page:dashboard')
            ->assertJsonPath('props.panel.navigation.1.label', 'Resources')
            ->assertJsonCount(3, 'props.panel.navigation.1.items')
            ->assertJsonCount(1, 'props.panel.switcher')
            ->assertJsonPath('props.panel.switcher.0.url', null)
            ->assertJsonPath('props.panel.search.recordsUrl', '/navigation/_search');
        $this->assertSame([], DB::getQueryLog());
        $this->assertSame('laraloop:layout-panel-left', TestPanel::make()->icon());
        NavigationPanel::$nodes = [Section::make('restricted')->items([Item::resource(NavigationResource::class, 'archive')])];
        $this->actingAs($this->user(['view_posts' => false]));
        $this->page('/navigation/dashboard')->assertJsonCount(1, 'props.panel.navigation')->assertJsonPath('props.panel.search.recordsUrl', null);
        $this->page('/navigation/archive')->assertForbidden();
        $this->actingAs($this->user(['panel' => false]))->page('/navigation/dashboard')->assertForbidden();
    }

    public function test_named_registrations_custom_order_and_fallback_keep_the_registered_configuration(): void
    {
        $this->actingAs($this->user());
        NavigationPanel::$nodes = [
            Item::make('host')->url('/host'),
            Section::make('content')->label('Content')->items([
                Item::resource(NavigationResource::class, 'archive')->label('Archive')->icon('app:archive'),
                Item::make('docs')->label('Documentation')->url('https://example.test/docs'),
            ]),
            Item::resource(NavigationResource::class, 'default'),
        ];
        $registry = app(PanelRegistry::class);
        $before = $registry->resources('tests:navigation');
        $props = $this->page('/navigation/dashboard')->assertOk()->json('props.panel');
        $this->assertSame(['page', 'link', 'section', 'page', 'section'], array_column($props['navigation'], 'kind'));
        $archive = $props['navigation'][2]['items'][0];
        $config = $registry->resolveResource('tests:navigation', NavigationResource::class, 'archive');
        $this->assertSame(['kind' => 'page', 'key' => $config->key(), 'label' => 'Archive', 'icon' => 'app:archive', 'url' => '/navigation/archive'], $archive);
        $this->assertSame('/navigation/fallback', $props['navigation'][4]['items'][0]['url']);
        $this->assertSame('/navigation/_search', $props['search']['recordsUrl']);
        $this->assertSame($before, $registry->resources('tests:navigation'));
        $this->assertSame(['published'], $config->newQuery(request())->getBindings());
        $this->assertSame('Posts', $config->resource->label());
        $this->assertNull($config->resource->icon());
    }

    public function test_resources_title_uses_composed_catalog_and_panel_icon_null_is_not_replaced(): void
    {
        $this->actingAs($this->user());
        $loader = app('translation.loader');
        $catalog = $loader->load('en', 'ui', 'laraloop');
        $catalog['@laraloop.shell.resources'] = 'Host resources';
        $loader = \Mockery::mock($loader)->makePartial();
        $loader->shouldReceive('load')->with('en', 'ui', 'laraloop')->andReturn($catalog);
        app('translator')->setLoaded([]);
        $translator = new Translator($loader, 'en');
        app()->instance(Translator::class, $translator);
        NavigationPanel::$panelIcon = null;
        $data = app(PanelPageData::class)->forPanel(app(PanelRegistry::class)->get('tests:navigation'));
        $this->assertSame('Host resources', $data['panel']['navigation'][1]['label']);
        $this->assertNull($data['panel']['icon']);
        $this->assertNull($data['panel']['switcher'][0]['icon']);
        NavigationPanel::$panelIcon = 'app:panel';
        $this->assertSame('app:panel', app(PanelPageData::class)->forPanel(app(PanelRegistry::class)->get('tests:navigation'))['panel']['icon']);
    }

    public static function invalidNavigation(): array
    {
        return array_map(fn ($case) => [$case], ['missing', 'ambiguous', 'resource-duplicate', 'section-duplicate', 'link-duplicate', 'nested', 'empty-key', 'empty-label', 'missing-url', 'empty-url', 'resource-url', 'invalid-node']);
    }

    #[DataProvider('invalidNavigation')]
    public function test_invalid_declarations_are_rejected_even_when_resource_access_is_denied(string $case): void
    {
        $this->actingAs($this->user(['view_posts' => false]));
        $this->expectException(\InvalidArgumentException::class);
        NavigationPanel::$nodes = match ($case) {
            'missing' => [Item::resource(NavigationResource::class, 'missing')],
            'ambiguous' => [Item::resource(NavigationResource::class)],
            'resource-duplicate' => [Item::resource(NavigationResource::class, 'default'), Section::make('content')->items([Item::resource(NavigationResource::class, 'default')])],
            'section-duplicate' => [Section::make('same'), Section::make('same')],
            'link-duplicate' => [Item::make('same')->url('/a'), Section::make('same')->items([Item::make('same')->url('/b')])],
            'nested' => [Section::make('parent')->items([Section::make('child')])],
            'empty-key' => [Item::make(' ')],
            'empty-label' => [Section::make('content')->label(' ')],
            'missing-url' => [Item::make('host')],
            'empty-url' => [Item::make('host')->url(' ')],
            'resource-url' => [Item::resource(PostResource::class)->url('/other')],
            'invalid-node' => ['not a node'],
        };
        app(PanelNavigation::class)->forPanel(app(PanelRegistry::class)->get('tests:navigation'), 'Resources');
    }

    public function test_switcher_uses_destination_identity_gate_hooks_and_restores_context(): void
    {
        $this->actingAs($this->user());
        Auth::guard('staff')->setUser($this->user(['id' => 2]));
        NavigationPanel::$targets = [NavigationTargetPanel::class, NavigationPanel::class];
        $checks = [];
        Gate::before(function ($user, $ability, $arguments) use (&$checks) {
            if ($ability === 'accessLaraloopPanel' && $arguments[0] instanceof NavigationTargetPanel) {
                $checks[] = [$user->id, auth()->getDefaultDriver(), auth()->id(), app()->getLocale()];

                return $user->id === 2;
            }

            return null;
        });
        app()->setLocale('it');
        $panel = app(PanelRegistry::class)->get('tests:navigation');
        $items = app(PanelSwitcher::class)->forPanel($panel, 'Sorgente', 'app:source');
        $this->assertSame(['tests:nav-target', 'tests:navigation'], array_column($items, 'key'));
        $this->assertSame(['key' => 'tests:nav-target', 'label' => 'Destinazione', 'icon' => null, 'url' => '/nav-target/home'], $items[0]);
        $this->assertNull($items[1]['url']);
        $this->assertSame([[2, 'staff', 2, 'it']], $checks);
        $this->assertSame([['staff', 2, 'it']], NavigationTargetPanel::$homeContext);
        $this->assertSame('web', Auth::getDefaultDriver());
        $this->assertSame(1, auth()->id());
        $this->assertSame('it', app()->getLocale());
        NavigationTargetPanel::$failHome = true;
        try {
            app(PanelSwitcher::class)->forPanel($panel, 'Sorgente', null);
            $this->fail('Target exception expected.');
        } catch (\LogicException $error) {
            $this->assertSame('Target home failed.', $error->getMessage());
        }
        $this->assertSame('web', Auth::getDefaultDriver());
        $this->assertSame(1, auth()->id());
        $this->assertSame('it', app()->getLocale());
    }

    public function test_switcher_omits_guest_and_denied_targets_without_reading_home(): void
    {
        $this->actingAs($this->user());
        NavigationPanel::$targets = [NavigationTargetPanel::class];
        NavigationTargetPanel::$failHome = true;
        $panel = app(PanelRegistry::class)->get('tests:navigation');
        $switcher = app(PanelSwitcher::class);
        $this->assertCount(1, $switcher->forPanel($panel, 'Source', null));
        Auth::guard('staff')->setUser($this->user(['id' => 2, 'panel' => false]));
        $this->assertCount(1, $switcher->forPanel($panel, 'Source', null));
        $this->assertSame([], NavigationTargetPanel::$homeContext);
        $this->assertSame('web', Auth::getDefaultDriver());
    }

    public static function invalidTargets(): array
    {
        return [['duplicate'], ['missing'], ['ambiguous']];
    }

    #[DataProvider('invalidTargets')]
    public function test_invalid_panel_references_do_not_depend_on_permissions(string $case): void
    {
        $registry = app(PanelRegistry::class);
        if ($case === 'ambiguous') {
            $first = new class extends NavigationTargetPanel
            {
                public string $suffix = 'a';

                public function key(): string
                {
                    return 'tests:ambiguous:'.$this->suffix;
                }

                public function path(): string
                {
                    return 'ambiguous-'.$this->suffix;
                }
            };
            $second = clone $first;
            $second->suffix = 'b';
            $registry->register($first);
            $registry->register($second);
            NavigationPanel::$targets = [$first::class];
        } else {
            NavigationPanel::$targets = $case === 'duplicate' ? [NavigationTargetPanel::class, NavigationTargetPanel::class] : [self::class];
        }
        $this->expectException(\InvalidArgumentException::class);
        app(PanelSwitcher::class)->forPanel($registry->get('tests:navigation'), 'Source', null);
    }

    public function test_panel_boundary_uses_native_version_reload_and_keeps_asset_versioning(): void
    {
        $this->actingAs($this->user());
        $this->record();
        $first = $this->page('/admin/posts')->assertOk()->json('version');
        $this->page('/admin/query', ['X-Inertia-Version' => $first])->assertOk()->assertJsonPath('version', $first);
        $this->page('/other/posts?per_page=10', ['X-Inertia-Version' => $first])
            ->assertStatus(409)->assertHeader('X-Inertia-Location', url('/other/posts?per_page=10'));
        $this->get('/other/posts')->assertOk()->assertViewIs('laraloop::app');
        $other = $this->page('/other/posts')->assertOk()->json('version');
        $this->assertNotSame($first, $other);
        $this->page('/admin/posts', ['X-Inertia-Version' => $other])->assertStatus(409);
        config(['app.asset_url' => 'https://assets.example.test/new-build']);
        $this->page('/admin/posts', ['X-Inertia-Version' => $first])->assertStatus(409);
        $this->assertNotSame($first, $this->page('/admin/posts')->json('version'));
        $this->actingAs($this->user(['panel' => false]));
        $this->page('/other/posts', ['X-Inertia-Version' => $first])->assertForbidden();
        $this->actingAs($this->user(['view_posts' => false]));
        $this->page('/other/posts')->assertForbidden();
        $this->get('/other/posts')->assertForbidden();
    }
}
