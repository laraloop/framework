<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Actions\Data\ActionData;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\Panel;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Selection\ResourceSelection;

final class ResourceController
{
    public function __construct(private readonly ResourcePageData $pages, private readonly ResourceAccess $access, private readonly ResourceContext $context, private readonly ActionPresenter $actions) {}

    private function record(Request $request, ResourceConfiguration $config, string $ability): Model
    {
        $record = $this->context->record($request, $config, (string) $request->route('record'));
        $this->access->authorize($ability, $record);

        return $record;
    }

    /** @return array{header:list<array<string, mixed>>, bulk:list<array<string, mixed>>} */
    private function pageActions(Panel $panel, ResourceConfiguration $config, string $page, ?Model $record = null): array
    {
        $definitions = $config->resource->actionDefinitions();
        $serialize = fn (array $actions) => array_values(array_map(fn (ActionData $action) => $action->toArray(), $actions));

        return [
            'header' => $serialize($this->actions->forPage($definitions, $panel, $config, $page, $page === 'index' ? 'standalone' : 'record', $record)),
            'bulk' => $page === 'index' ? $serialize($this->actions->forPage($definitions, $panel, $config, $page, 'bulk')) : [],
        ];
    }

    public function index(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);
        $definitions = $config->resource->actionDefinitions();
        $definition = $config->resource->table();
        $criteria = new TableQuery($definition, $request);
        $selection = null;
        if ($request->query->has('selection')) {
            if (! $request->query->has('filters')) {
                $criteria->data->errors[] = ['source' => 'filters', 'condition' => null, 'message' => __('Filters are required for the selected view. Reset criteria to recover.')];
            }
            try {
                $selection = ResourceSelection::fromJson($request->query('selection'));
            } catch (InvalidArgumentException) {
                $criteria->data->errors[] = ['source' => 'selection', 'condition' => null, 'message' => __('Invalid selection descriptor. Reset criteria to recover.')];
            }
        }
        $table = null;
        if ($criteria->data->valid()) {
            if ($selection !== null) {
                $query = $selection->query($config, $request, $criteria);
                $criteria->applySort($query);
            } else {
                $query = $config->newQuery($request, true);
                $criteria->apply($query);
            }
            $records = $query->paginate($criteria->perPage, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()]);
            foreach ($records->items() as $index => $record) {
                $table->rows[$index]->actions = $this->actions->forPage($definitions, $panel, $config, 'index', 'record', $record);
            }
        }
        $links = ['index' => $this->context->url($panel, $config, 'index')];

        return Inertia::render('ResourceIndex', [...$this->pages->forResource($panel, $config), 'table' => $table?->toArray(), 'tableQuery' => $criteria->data->toArray(), 'selectionView' => $selection?->toArray(), 'links' => $links, 'actions' => $this->pageActions($panel, $config, 'index')]);
    }

    public function show(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);
        $record = $this->record($request, $config, 'view');

        return Inertia::render('ResourceDetail', [
            ...$this->pages->forResource($panel, $config),
            'recordKey' => (string) $record->getRouteKey(),
            'detail' => $config->resource->detail()->toData($record)->toArray(),
            'links' => ['index' => $this->context->url($panel, $config, 'index')],
            'actions' => $this->pageActions($panel, $config, 'detail', $record),
        ]);
    }

    public function create(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);
        $this->access->authorize('create', $config->resource->model());

        return $this->formPage($panel, $config, new ($config->resource->model()), 'create');
    }

    public function edit(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);

        return $this->formPage($panel, $config, $this->record($request, $config, 'update'), 'edit');
    }

    private function formPage(Panel $panel, ResourceConfiguration $config, Model $record, string $operation): Response
    {
        $context = new FormContext($operation, $record);
        $form = $operation === 'create' ? $config->resource->createForm($context) : $config->resource->editForm($context);

        return Inertia::render('ResourceForm', [
            ...$this->pages->forResource($panel, $config),
            'formKey' => $panel->key().'|'.$config->key().'|'.$operation.'|'.$record->getRouteKey(),
            'operation' => $operation,
            'recordKey' => $record->exists ? (string) $record->getRouteKey() : null,
            'form' => $form->toData($context)->toArray(),
            'submit' => [
                'method' => $operation === 'create' ? 'post' : 'patch',
                'url' => $this->context->url($panel, $config, $operation === 'create' ? 'store' : 'update', $operation === 'create' ? null : $record),
            ],
            'links' => ['index' => $this->context->url($panel, $config, 'index')],
            'actions' => $operation === 'edit' ? $this->pageActions($panel, $config, 'edit', $record) : ['header' => [], 'bulk' => []],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$panel, $config] = $this->context->resolve($request);
        $this->access->authorize('create', $config->resource->model());
        $record = new ($config->resource->model());
        $context = new FormContext('create', $record);
        $form = $config->resource->createForm($context);
        try {
            $validated = $form->validate($context, $request->all());
        } catch (ValidationException $exception) {
            throw $exception->errorBag('laraloopResource');
        }
        $form->fill($context, $validated);
        $record->save();
        $canEdit = $this->access->allows('update', $record);

        return redirect($this->context->url($panel, $config, $canEdit ? 'edit' : 'index', $canEdit ? $record : null));
    }

    public function update(Request $request): RedirectResponse
    {
        [$panel, $config] = $this->context->resolve($request);
        $record = $this->record($request, $config, 'update');
        $context = new FormContext('edit', $record);
        $form = $config->resource->editForm($context);
        try {
            $validated = $form->validate($context, $request->all());
        } catch (ValidationException $exception) {
            throw $exception->errorBag('laraloopResource');
        }
        $form->fill($context, $validated);
        $record->save();

        return redirect($this->context->url($panel, $config, 'edit', $record));
    }
}
