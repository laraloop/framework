<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;

final class ResourceController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly ResourceAccess $access) {}

    /** @return array{Panel, ResourceConfiguration} */
    private function context(Request $request): array
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $config = $this->panels->resource($panel->key(), (string) $request->route('_laraloop_resource'));
        $this->access->authorize('viewAny', $config->resource->model());

        return [$panel, $config];
    }

    private function record(Request $request, ResourceConfiguration $config, string $ability): Model
    {
        $query = $config->newQuery($request);
        $record = $query->where($query->getModel()->qualifyColumn($query->getModel()->getRouteKeyName()), $request->route('record'))->firstOrFail();
        $this->access->authorize($ability, $record);

        return $record;
    }

    private function url(Panel $panel, ResourceConfiguration $config, string $operation, ?Model $record = null): string
    {
        return route($config->routeName($panel->key(), $operation), $record ? ['record' => $record->getRouteKey()] : [], false);
    }

    /** @return array<string, mixed> */
    private function page(Panel $panel, ResourceConfiguration $config): array
    {
        $navigation = [];
        foreach ($this->panels->resources($panel->key()) as $item) {
            if ($this->access->allows('viewAny', $item->resource->model())) {
                $navigation[] = ['key' => $item->key(), 'label' => $item->resource->label(), 'url' => $this->url($panel, $item, 'index')];
            }
        }

        return [
            'panel' => ['key' => $panel->key(), 'label' => $panel->label(), 'navigation' => $navigation],
            'resource' => ['key' => $config->key(), 'label' => $config->resource->label()],
            'ui' => [
                'yes' => __('Yes'),
                'no' => __('No'),
                'empty' => __('No records yet'),
                'resetCriteria' => __('Reset criteria'),
                'invalidCriteria' => __('Correct the criteria to display records.'),
                'index' => __('All records'),
                'create' => __('Create'),
                'edit' => __('Edit'),
                'view' => __('View'),
                'save' => __('Save'),
                'saved' => __('Saved'),
                'errors' => __('Please check the highlighted fields.'),
            ],
        ];
    }

    /** @return array<string, string> */
    private function recordLinks(Panel $panel, ResourceConfiguration $config, Model $record): array
    {
        $links = [];
        if ($this->access->allows('view', $record)) {
            $links['view'] = $this->url($panel, $config, 'show', $record);
        }
        if ($this->access->allows('update', $record)) {
            $links['edit'] = $this->url($panel, $config, 'edit', $record);
        }

        return $links;
    }

    public function index(Request $request): Response
    {
        [$panel, $config] = $this->context($request);
        $definition = $config->resource->table();
        $criteria = new TableQuery($definition, $request);
        $table = null;
        if ($criteria->data->valid()) {
            $query = $config->newQuery($request, true);
            $criteria->apply($query);
            $records = $query->paginate(20, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()]);
            foreach ($records->items() as $index => $record) {
                $table->rows[$index]->links = $this->recordLinks($panel, $config, $record);
            }
        }
        $links = ['index' => $this->url($panel, $config, 'index')];
        if ($this->access->allows('create', $config->resource->model())) {
            $links['create'] = $this->url($panel, $config, 'create');
        }

        return Inertia::render('ResourceIndex', [...$this->page($panel, $config), 'table' => $table?->toArray(), 'tableQuery' => $criteria->data->toArray(), 'links' => $links]);
    }

    public function show(Request $request): Response
    {
        [$panel, $config] = $this->context($request);
        $record = $this->record($request, $config, 'view');

        return Inertia::render('ResourceDetail', [
            ...$this->page($panel, $config),
            'recordKey' => (string) $record->getRouteKey(),
            'detail' => $config->resource->detail()->toData($record)->toArray(),
            'links' => ['index' => $this->url($panel, $config, 'index'), ...$this->recordLinks($panel, $config, $record)],
        ]);
    }

    public function create(Request $request): Response
    {
        [$panel, $config] = $this->context($request);
        $this->access->authorize('create', $config->resource->model());

        return $this->formPage($panel, $config, new ($config->resource->model()), 'create');
    }

    public function edit(Request $request): Response
    {
        [$panel, $config] = $this->context($request);

        return $this->formPage($panel, $config, $this->record($request, $config, 'update'), 'edit');
    }

    private function formPage(Panel $panel, ResourceConfiguration $config, Model $record, string $operation): Response
    {
        $context = new FormContext($operation, $record);
        $form = $operation === 'create' ? $config->resource->createForm($context) : $config->resource->editForm($context);

        return Inertia::render('ResourceForm', [
            ...$this->page($panel, $config),
            'formKey' => $panel->key().'|'.$config->key().'|'.$operation.'|'.$record->getRouteKey(),
            'operation' => $operation,
            'form' => $form->toData($context)->toArray(),
            'submit' => [
                'method' => $operation === 'create' ? 'post' : 'patch',
                'url' => $this->url($panel, $config, $operation === 'create' ? 'store' : 'update', $operation === 'create' ? null : $record),
            ],
            'links' => ['index' => $this->url($panel, $config, 'index'), ...($operation === 'edit' ? $this->recordLinks($panel, $config, $record) : [])],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$panel, $config] = $this->context($request);
        $this->access->authorize('create', $config->resource->model());
        $record = new ($config->resource->model());
        $context = new FormContext('create', $record);
        $form = $config->resource->createForm($context);
        $validated = $form->validate($context, $request->all());
        $form->fill($context, $validated);
        $record->save();
        $canEdit = $this->access->allows('update', $record);

        return redirect($this->url($panel, $config, $canEdit ? 'edit' : 'index', $canEdit ? $record : null));
    }

    public function update(Request $request): RedirectResponse
    {
        [$panel, $config] = $this->context($request);
        $record = $this->record($request, $config, 'update');
        $context = new FormContext('edit', $record);
        $form = $config->resource->editForm($context);
        $validated = $form->validate($context, $request->all());
        $form->fill($context, $validated);
        $record->save();

        return redirect($this->url($panel, $config, 'edit', $record));
    }
}
