<?php

declare(strict_types=1);

namespace Laraloop\Http\Auth;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laraloop\Auth\AuthUrls;
use Laraloop\Panels\PanelRegistry;
use Symfony\Component\HttpFoundation\Response;

/** @internal Authentication forms do not replace an existing identity. */
final class RedirectAuthenticated
{
    public function __construct(private readonly PanelRegistry $panels, private readonly AuthUrls $urls) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        if (Auth::guard($panel->guard())->check()) {
            if ($panel->hasLogin()) {
                Gate::authorize('accessLaraloopPanel', $panel);

                return redirect($panel->homeUrl());
            }

            return redirect($this->urls->requiredLogin($panel, $request));
        }

        return $next($request);
    }
}
