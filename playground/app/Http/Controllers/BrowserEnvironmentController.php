<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\BrowserEnvironment;
use Illuminate\Http\JsonResponse;

class BrowserEnvironmentController
{
    public function __invoke(): JsonResponse
    {
        abort_unless(app()->environment('browser-testing'), 404);

        return response()->json(BrowserEnvironment::describe());
    }
}
