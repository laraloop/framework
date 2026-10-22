<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laraloop\Panels\PanelRegistry;
use Symfony\Component\HttpFoundation\Response;

final class ResolvePanel
{
    public function __construct(private readonly PanelRegistry $panels) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        Auth::shouldUse($panel->guard());
        if (Auth::guard($panel->guard())->guest()) {
            throw new AuthenticationException('Unauthenticated.', [$panel->guard()]);
        }
        $locale = app()->getLocale();
        app()->setLocale($panel->locale());
        try {
            Gate::authorize('accessLaraloopPanel', $panel);

            return $next($request);
        } finally {
            app()->setLocale($locale);
        }
    }
}
