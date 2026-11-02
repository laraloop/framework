<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraloop\Operations\Operation;
use Laraloop\Panels\PanelRegistry;

/** @internal Personal persisted outcome, independent of the current Action definition. */
final class OperationController
{
    public function __invoke(Request $request, PanelRegistry $panels): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof Model && method_exists($actor, 'notifications'), 403);
        $panel = $panels->get((string) $request->route('_laraloop_panel'));
        $operation = Operation::query()->where('panel_key', $panel->key())->where('actor_type', $actor->getMorphClass())
            ->where('actor_id', (string) $actor->getAuthIdentifier())->findOrFail((string) $request->route('operation'));

        return response()->json([
            'id' => $operation->getKey(), 'title' => $operation->getAttribute('title'), 'status' => $operation->getAttribute('status'),
            'createdAt' => $operation->getAttribute('created_at')->toISOString(),
            'startedAt' => $operation->getAttribute('started_at')?->toISOString(),
            'finishedAt' => $operation->getAttribute('finished_at')?->toISOString(),
            'result' => $operation->getAttribute('result'),
        ]);
    }
}
