<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laraloop\Auth\AuthUrls;
use Laraloop\Panels\PanelRegistry;
use Symfony\Component\HttpFoundation\Response;

final class AuthorizePanel
{
    public function __construct(private readonly PanelRegistry $panels, private readonly AuthUrls $urls) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        if (Auth::guard($panel->guard())->guest()) {
            if ($request->expectsJson()) {
                throw new AuthenticationException('Unauthenticated.', [$panel->guard()]);
            }
            $login = $this->urls->login($panel, $request);
            abort_if($login === null, 401);
            throw new AuthenticationException('Unauthenticated.', [$panel->guard()], $login);
        }
        Gate::authorize('accessLaraloopPanel', $panel);

        return $next($request);
    }
}
