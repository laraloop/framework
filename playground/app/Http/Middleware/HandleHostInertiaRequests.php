<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleHostInertiaRequests extends Middleware
{
    protected $rootView = 'host';

    public function share(Request $request): array
    {
        return [...parent::share($request), 'hostMarker' => 'Playground host', 'csrfToken' => csrf_token(), 'authenticated' => $request->user() !== null];
    }
}
