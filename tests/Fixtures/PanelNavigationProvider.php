<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Details\Detail;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Search\GlobalSearch;
use Laraloop\Tables\Table;

class NavigationResource extends PostResource
{
    public function globalSearch(): ?GlobalSearch
    {
        return GlobalSearch::make()->searchable(['title']);
    }

    public function table(): Table
    {
        throw new \LogicException('Menu must not build Table.');
    }

    public function form(FormContext $context): Form
    {
        throw new \LogicException('Menu must not build Form.');
    }

    public function detail(): Detail
    {
        throw new \LogicException('Menu must not build Detail.');
    }
}

class NavigationPanel extends TestPanel
{
    protected static string $key = 'tests:navigation';

    protected static string $path = 'navigation';

    public static array $nodes = [];

    public static array $targets = [];

    public static ?string $panelIcon = 'laraloop:layout-panel-left';

    public function dashboard(): ?Dashboard
    {
        return Dashboard::make();
    }

    public function navigation(): array
    {
        return self::$nodes;
    }

    public function switchablePanels(): array
    {
        return self::$targets;
    }

    public function icon(): ?string
    {
        return self::$panelIcon;
    }

    public function homeUrl(): string
    {
        throw new \LogicException('Current home must not be read.');
    }

    public function resources(): array
    {
        return [
            NavigationResource::make()->query(fn ($q) => $q->where('status', 'draft')),
            NavigationResource::make('archive')->routeSlug('archive')->query(fn ($q) => $q->where('status', 'published')),
            PostResource::make('fallback')->routeSlug('fallback'),
        ];
    }
}

class NavigationTargetPanel extends TestPanel
{
    protected static string $key = 'tests:nav-target';

    protected static string $path = 'nav-target';

    protected static string $guard = 'staff';

    public static bool $failHome = false;

    public static array $homeContext = [];

    public function resources(): array
    {
        return [];
    }

    public function icon(): ?string
    {
        return null;
    }

    public function label(): string
    {
        return app()->getLocale() === 'it' ? 'Destinazione' : 'Destination';
    }

    public function homeUrl(): string
    {
        self::$homeContext[] = [auth()->getDefaultDriver(), auth()->id(), app()->getLocale()];
        if (self::$failHome) {
            throw new \LogicException('Target home failed.');
        }

        return '/'.$this->path().'/home';
    }
}

class PanelNavigationProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        $panels->register(NavigationPanel::make());
        $panels->register(NavigationTargetPanel::make());
    }
}
