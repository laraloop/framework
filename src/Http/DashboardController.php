<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Widgets\WidgetContext;

final class DashboardController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly PanelPageData $pages) {}

    public function show(Request $request): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $dashboard = $panel->dashboard();
        abort_if($dashboard === null, 404);

        return Inertia::render('Dashboard', [...$this->pages->forPanel($panel, 'laraloop:page:dashboard'),
            'dashboard' => $dashboard->toData(new WidgetContext($request, $panel, CarbonImmutable::now(config('app.timezone'))))]);
    }

    public function widget(Request $request, string $widget): JsonResponse
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $dashboard = $panel->dashboard();
        abort_if($dashboard === null, 404);
        $definition = $dashboard->widgets()[$widget] ?? null;
        abort_if($definition === null, 404);

        return response()->json($definition->toData(new WidgetContext($request, $panel, CarbonImmutable::now(config('app.timezone'))), $request->url(), readPeriod: true));
    }
}
