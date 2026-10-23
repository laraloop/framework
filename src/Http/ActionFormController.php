<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraloop\Actions\ActionRunner;

final class ActionFormController
{
    public function __invoke(Request $request, ActionRunner $runner): JsonResponse
    {
        return response()->json($runner->prepare($request)->toArray());
    }
}
