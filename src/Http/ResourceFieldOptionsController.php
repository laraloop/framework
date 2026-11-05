<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\FormContext;
use Laraloop\Relations\RelationContext;

final class ResourceFieldOptionsController
{
    public function __construct(private readonly ResourceContext $resources, private readonly ResourceAccess $access) {}

    public function __invoke(Request $request): JsonResponse
    {
        $relation = $request->route('relation') === null ? null : RelationContext::resolve($request);
        $relation?->hasOneOrMany();
        [$panel, $config] = $relation === null ? $this->resources->resolve($request) : [$relation->panel, $relation->resource];
        $recordParameter = $relation === null ? 'record' : 'related_record';
        $input = $request->validate([
            'operation' => ['required', 'in:create,edit'],
            $recordParameter => ['required_if:operation,edit', 'prohibited_if:operation,create', 'string'],
            'q' => ['nullable', 'string', 'max:500'],
        ]);
        $operation = $input['operation'];
        $record = $operation === 'edit'
            ? ($relation?->record($input[$recordParameter]) ?? $this->resources->record($request, $config, $input[$recordParameter]))
            : ($relation?->make() ?? new ($config->resource->model()));
        $this->access->authorize($operation === 'edit' ? 'update' : 'create', $operation === 'edit' ? $record : $config->resource->model());
        $context = new FormContext($operation, $record, $request, $panel, $config, $relation);
        $form = $operation === 'edit' ? $config->resource->editForm($context) : $config->resource->createForm($context);
        if ($operation === 'create') {
            $relation?->createDecision($form, $context)->authorize();
        }
        foreach ($form->fields($context) as $field) {
            if ($field->name === $request->route('field') && $field instanceof ProvidesOptions) {
                return response()->json(['items' => $field->options($context, $input['q'] ?? '')]);
            }
        }
        abort(404);
    }
}
