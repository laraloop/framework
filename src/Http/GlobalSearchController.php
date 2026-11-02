<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Search\GlobalSearchResults;

final class GlobalSearchController
{
    public function __invoke(Request $request, PanelRegistry $panels, GlobalSearchResults $results): JsonResponse
    {
        $input = $request->validate(['q' => ['nullable', 'string', 'max:500']]);
        $panel = $panels->get((string) $request->route('_laraloop_panel'));

        return response()->json(['items' => $results->forPanel($panel, $request, $input['q'] ?? '')]);
    }
}
