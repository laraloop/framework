<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'laraloop::app';

    public function version(Request $request): string
    {
        // A Panel change restarts the document/bootstrap through Inertia's version protocol.
        return (string) $request->route('_laraloop_panel').':'.($request->route('_laraloop_auth') ? 'auth' : 'resource').':'.parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return parent::share($request);
    }
}
