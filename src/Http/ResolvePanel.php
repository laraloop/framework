<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laraloop\Panels\PanelRegistry;
use Symfony\Component\HttpFoundation\Response;

final class ResolvePanel
{
    public function __construct(private readonly PanelRegistry $panels) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $guard = Auth::getDefaultDriver();
        $locale = app()->getLocale();
        try {
            Auth::shouldUse($panel->guard());
            $effectiveLocale = $panel->locale();
            $locales = $panel->account()?->locales() ?? [];
            if ($locales !== []) {
                $user = Auth::user();
                $preferred = $user instanceof Model ? $user->getAttribute('locale') : null;
                if (is_string($preferred) && array_key_exists($preferred, $locales)) {
                    $effectiveLocale = $preferred;
                }
            }
            app()->setLocale($effectiveLocale);

            return $next($request);
        } finally {
            Auth::shouldUse($guard);
            app()->setLocale($locale);
        }
    }
}
