<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Actions\ActionPresenter;
use Laraloop\Actions\Data\ActionData;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Forms\ResourceRelationships;
use Laraloop\Notifications\Notification;
use Laraloop\Panels\Panel;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Uploads\ResourceUploads;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

final class ResourceController
{
    public function __construct(private readonly ResourcePageData $pages, private readonly ResourceAccess $access, private readonly ResourceContext $context, private readonly ActionPresenter $actions, private readonly ResourceRecordData $records) {}

    /** @return array{Panel, ResourceConfiguration, RelationContext|null} */
    private function resolve(Request $request): array
    {
        if ($request->route('relation') !== null) {
            $relation = RelationContext::resolve($request);
            $relation->hasOneOrMany();
            abort_if($relation->isHasOne() && $this->isJsonResource($request), 404);

            return [$relation->panel, $relation->resource, $relation];
        }
        [$panel, $config] = $this->context->resolve($request);

        return [$panel, $config, null];
    }

    private function record(Request $request, ResourceConfiguration $config, string $ability, ?RelationContext $relation = null): Model
    {
        $record = $relation?->record((string) $request->route('relatedRecord'), $ability === 'view') ?? $this->context->record($request, $config, (string) $request->route('record'), $ability === 'view');
        $this->access->authorize($ability, $record);

        return $record;
    }

    public function index(Request $request): Response
    {
        [$panel, $config] = $this->context->resolve($request);
        $definition = $config->resource->table();
        $model = new ($config->resource->model());
        $standaloneActions = $definition->getStandaloneActions($model);
        $rowActions = $definition->getRowActions($model);
        $bulkActions = $definition->getBulkActions($model);
        foreach ($definition->getFilters() as $filter) {
            $filter->validateModel(new ($config->resource->model()));
        }
        $criteria = new TableQuery($definition, $request);
        $table = null;
        if ($criteria->data->valid()) {
            $query = $config->newQuery($request, true);
            $criteria->apply($query);
            $records = $query->paginate($criteria->perPage, page: $criteria->page);
            $table = $definition->toData($records->items(), ['page' => $records->currentPage(), 'perPage' => $records->perPage(), 'total' => $records->total()], new ResourceReadContext($panel, $config, $request, 'table'));
            foreach ($records->items() as $index => $record) {
                $table->rows[$index]->actions = $this->actions->present($rowActions, $panel, $config, $record);
            }
        }
        $links = ['index' => $this->context->url($panel, $config, 'index')];

        return Inertia::render('ResourceIndex', [...$this->pages->forResource($panel, $config), 'table' => $table?->toArray(), 'tableQuery' => $criteria->data->toArray(), 'links' => $links, 'actions' => ['header' => array_map(fn (ActionData $action) => $action->toArray(), $this->actions->present($standaloneActions, $panel, $config)), 'bulk' => array_map(fn (ActionData $action) => $action->toArray(), $this->actions->present($bulkActions, $panel, $config))]]);
    }

    public function show(Request $request): HttpResponse
    {
        [$panel, $config, $relation] = $this->resolve($request);
        abort_if($relation?->isHasOne() ?? false, 404);
        $record = $this->record($request, $config, 'view', $relation);
        $detail = $config->resource->detail();

        $data = $detail->toData($record, new ResourceReadContext($panel, $config, $request, 'detail', $relation))->toArray();
        if ($this->isJsonResource($request)) {
            return response()->json([
                'title' => $config->resource->label().' · #'.$record->getRouteKey(),
                'detail' => $data,
            ])->setVary(['Accept', 'X-Inertia']);
        }

        return Inertia::render('ResourceDetail', [
            ...$this->records->forRecord($panel, $config, $record, $detail, $relation === null ? $config->resource->relationDefinitions() : [], origin: $relation),
            'detail' => $data,
        ])->toResponse($request)->setVary(['Accept', 'X-Inertia']);
    }

    public function create(Request $request): HttpResponse
    {
        [$panel, $config, $relation] = $this->resolve($request);
        $this->access->authorize('create', $config->resource->model());

        return $this->formPage($request, $panel, $config, $relation?->make() ?? new ($config->resource->model()), 'create', $relation);
    }

    public function edit(Request $request): HttpResponse
    {
        [$panel, $config, $relation] = $this->resolve($request);

        return $this->formPage($request, $panel, $config, $this->record($request, $config, 'update', $relation), 'edit', $relation);
    }

    private function form(ResourceConfiguration $config, FormContext $context): Form
    {
        $resource = $config->resource;
        $form = $context->operation === 'create' ? $resource->createForm($context) : $resource->editForm($context);
        if ($context->operation === 'create') {
            $context->relation?->createDecision($form, $context)->authorize();
        }

        if ($context->relation?->isHasOne()) {
            foreach ($form->getActions($context) as $action) {
                $action->assertContext($context->relation);
            }
        }

        return $form;
    }

    private function formPage(Request $request, Panel $panel, ResourceConfiguration $config, Model $record, string $operation, ?RelationContext $relation = null): HttpResponse
    {
        $context = new FormContext($operation, $record, $request, $panel, $config, $relation);
        $form = $this->form($config, $context);
        new ResourceUploads($form, $context);
        $submit = $operation === 'create' ? 'store' : 'update';
        $subject = $operation === 'create' ? null : $record;
        $data = [
            'formKey' => $panel->key().'|'.$config->key().'|'.($relation === null ? '' : $relation->formKey().'|').$operation.'|'.$record->getRouteKey(),
            'operation' => $operation,
            'form' => $form->toData($context)->toArray(),
            'submit' => ['method' => $operation === 'create' ? 'post' : 'patch', 'url' => $relation?->url($submit, $subject) ?? $this->context->url($panel, $config, $submit, $subject)],
        ];
        if ($this->isJsonResource($request)) {
            return response()->json([
                ...$data,
                'title' => $operation === 'create' ? __('laraloop::messages.create') : __('laraloop::messages.edit'),
                'subtitle' => $operation === 'edit' ? $config->resource->recordTitle($record) : null,
            ])->setVary(['Accept', 'X-Inertia']);
        }
        $links = ['index' => $this->context->url($panel, $config, 'index')];
        if ($relation !== null) {
            $links['back'] = $relation->back();
        }

        return Inertia::render('ResourceForm', [
            ...$this->pages->forResource($panel, $config),
            ...$data,
            'recordKey' => $record->exists ? (string) $record->getRouteKey() : null,
            'links' => $links,
            'actions' => $operation === 'edit' ? ['header' => array_map(fn (ActionData $action) => $action->toArray(), $this->actions->present($form->getActions($context), $panel, $config, $record, $relation)), 'bulk' => []] : ['header' => [], 'bulk' => []],
        ])->toResponse($request)->setVary(['Accept', 'X-Inertia']);
    }

    private function isJsonResource(Request $request): bool
    {
        return $request->wantsJson() && ! $request->header('X-Inertia');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        return $this->save($request, 'create');
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        return $this->save($request, 'edit');
    }

    private function save(Request $request, string $operation): RedirectResponse|JsonResponse
    {
        $json = $this->isJsonResource($request);
        $flash = $json ? Inertia::getFlashed() : [];
        try {
            [$panel, $config, $relation] = $this->resolve($request);
            if ($operation === 'create') {
                $this->access->authorize('create', $config->resource->model());
                $record = $relation?->make() ?? new ($config->resource->model());
            } else {
                $record = $this->record($request, $config, 'update', $relation);
            }
            $context = new FormContext($operation, $record, $request, $panel, $config, $relation);
            $form = $this->form($config, $context);
            $input = $relation?->normalize($form, $context, $request->all()) ?? $request->all();
            try {
                $uploads = new ResourceUploads($form, $context);
                $relationships = new ResourceRelationships($form, $context);
                $validated = $form->validate($context, $relationships->normalize($uploads->normalize($input)));
                try {
                    $values = $uploads->store($validated);
                } catch (Throwable $exception) {
                    $uploads->discardNew();
                    throw $exception;
                }
                $persist = function () use ($form, $context, $values, $config, $record, $relation, $uploads, $relationships, $validated): void {
                    try {
                        $form->fill($context, $values);
                        $config->resource->beforeSave($context);
                    } catch (Throwable $exception) {
                        $uploads->discardNew();
                        throw $exception;
                    }
                    $saved = $relation !== null ? $relation->save($record) : $record->save();
                    if (! $saved) {
                        $uploads->discardNew();
                        throw new RuntimeException('Resource persistence was cancelled.');
                    }
                    $relationships->persist($validated);
                };
                if ($relationships->participates()) {
                    $record->getConnection()->transaction($persist);
                } else {
                    $persist();
                }
            } catch (ValidationException $exception) {
                throw $exception->errorBag('laraloopResource');
            }
            $config->resource->afterSave($context);
            $uploads->prune();
        } catch (Throwable $exception) {
            if ($json) {
                // A failed JSON request must not leave its hook notifications for the next visit.
                Inertia::pullFlashed();
                Inertia::flash($flash);
            }
            throw $exception;
        }
        if (! isset(Inertia::getFlashed()['laraloop']['toast'])) {
            Notification::make(__('laraloop::messages.saved'))->success()->toast();
        }
        if ($json) {
            return response()->json(['saved' => true])->setVary(['Accept', 'X-Inertia']);
        }
        if ($relation !== null) {
            return redirect($relation->url('index'))->setVary(['Accept', 'X-Inertia']);
        }
        $canEdit = $operation === 'edit' || $this->access->allows('update', $record);

        return redirect($this->context->url($panel, $config, $canEdit ? 'edit' : 'index', $canEdit ? $record : null))->setVary(['Accept', 'X-Inertia']);
    }
}
