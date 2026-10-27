<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\FormContext;

final class ResourceFieldOptionsController
{
    public function __construct(private readonly ResourceContext $resources, private readonly ResourceAccess $access) {}

    public function __invoke(Request $request): JsonResponse
    {
        [$panel, $config] = $this->resources->resolve($request);
        $input = $request->validate([
            'operation' => ['required', 'in:create,edit'],
            'record' => ['required_if:operation,edit', 'prohibited_if:operation,create', 'string'],
            'q' => ['nullable', 'string', 'max:500'],
        ]);
        $operation = $input['operation'];
        $record = $operation === 'edit'
            ? $this->resources->record($request, $config, $input['record'])
            : new ($config->resource->model());
        $this->access->authorize($operation === 'edit' ? 'update' : 'create', $operation === 'edit' ? $record : $config->resource->model());
        $context = new FormContext($operation, $record, $request, $panel, $config);
        $form = $operation === 'edit' ? $config->resource->editForm($context) : $config->resource->createForm($context);
        foreach ($form->fields($context) as $field) {
            if ($field->name === $request->route('field') && $field instanceof ProvidesOptions) {
                return response()->json(['items' => $field->options($context, $input['q'] ?? '')]);
            }
        }
        abort(404);
    }
}
