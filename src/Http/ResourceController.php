<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Actions\Data\ActionData;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;

final class ResourceController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly ResourceAccess $access, private readonly ResourceContext $context, private readonly ActionPresenter $actions) {}

    private function record(Request $request, ResourceConfiguration $config, string $ability): Model
    {
        $record = $this->context->record($request, $config, (string) $request->route('record'));
        $this->access->authorize($ability, $record);

        return $record;
    }

    /** @return array<string, mixed> */
    private function page(Panel $panel, ResourceConfiguration $config): array
    {
        $navigation = [];
        foreach ($this->panels->resources($panel->key()) as $item) {
            if ($this->access->allows('viewAny', $item->resource->model())) {
                $navigation[] = ['key' => $item->key(), 'label' => $item->resource->label(), 'url' => $this->context->url($panel, $item, 'index')];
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
                'moreActions' => __('More actions'),
                'close' => __('Close'),
                'retry' => __('Retry'),
                'recoverSession' => __('Sign in again'),
                'loadFailed' => __('Unable to load this action.'),
                'sessionExpired' => __('Your session has expired. Sign in again to continue.'),
                'processing' => __('Processing…'),
                'selected' => __(':count selected'),
                'allSelected' => __('All results selected'),
                'excluded' => __(':count excluded'),
                'excludedByPolicy' => __(':count records excluded by authorization.'),
                'selectAllResults' => __('Select all results'),
                'clearSelection' => __('Clear selection'),
                'tableActions' => __('Table actions'),
            ],
        ];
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
        $table = null;
        if ($criteria->data->valid()) {
            $query = $config->newQuery($request, true);
            $criteria->apply($query);
            $records = $query->paginate(20, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()]);
            foreach ($records->items() as $index => $record) {
                $table->rows[$index]->actions = $this->actions->forPage($definitions, $panel, $config, 'index', 'record', $record);
            }
        }
        $links = ['index' => $this->context->url($panel, $config, 'index')];

        return Inertia::render('ResourceIndex', [...$this->page($panel, $config), 'table' => $table?->toArray(), 'tableQuery' => $criteria->data->toArray(), 'links' => $links, 'actions' => $this->pageActions($panel, $config, 'index')]);
    }

    public function show(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);
        $record = $this->record($request, $config, 'view');

        return Inertia::render('ResourceDetail', [
            ...$this->page($panel, $config),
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
            ...$this->page($panel, $config),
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
