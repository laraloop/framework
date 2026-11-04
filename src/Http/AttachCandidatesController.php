<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Laraloop\Actions\ActionRejected;
use Laraloop\Actions\ActionResolver;
use Laraloop\Actions\AttachAction;
use Laraloop\Actions\AttachCatalog;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Tables\Query\TableQuery;

final class AttachCandidatesController
{
    public function __invoke(Request $request, ActionResolver $resolver): JsonResponse
    {
        try {
            $invocation = $resolver->definition($request);
        } catch (ActionRejected $exception) {
            return response()->json(['message' => $exception->getMessage()], $exception->status);
        }
        $action = $invocation->action;
        $relation = $invocation->relation;
        abort_unless($action instanceof AttachAction && $relation !== null, 404);
        $input = Validator::make($request->query(), ['picker' => ['sometimes', 'array:filters,sort,page,per_page']])->validate();
        $table = $action->tableDefinition($relation->resource);
        $criteria = new TableQuery($table, $input['picker'] ?? []);
        if (! $criteria->data->valid()) {
            return response()->json(['message' => __('laraloop::messages.invalid_criteria'), 'errors' => ['_action' => array_column($criteria->data->errors, 'message')]], 422);
        }
        $query = (new AttachCatalog($relation, $action))->query(true);
        $criteria->apply($query);
        $records = $query->paginate($criteria->perPage, page: $criteria->page);
        $data = $table->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()], new ResourceReadContext($relation->panel, $relation->resource, $request, 'table', $relation, $action->name));

        return response()->json(['key' => $action->name, 'table' => $data->toArray(), 'tableQuery' => $criteria->data->toArray()]);
    }
}
