<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'laraloop::app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return parent::share($request);
    }
}
