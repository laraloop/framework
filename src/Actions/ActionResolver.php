<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\RelationContext;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Selection\ResourceSelection;

/** @internal Shared definition and target resolution for HTTP and workers. */
final class ActionResolver
{
    public function __construct(private readonly ResourceContext $context, private readonly ResourceAccess $access) {}

    public function definition(Request $request): ActionInvocation
    {
        $relation = $request->route('relation') !== null ? RelationContext::resolve($request) : null;
        $collection = $relation?->definition;
        abort_unless($collection === null || $collection instanceof HasMany || $collection instanceof BelongsToMany, 404);
        [$panel, $config] = $relation !== null
            ? [$relation->panel, $relation->resource] : $this->context->resolve($request);
        $input = $request->isMethod('GET') ? $request->query() : $request->all();
        // GET serializers omit empty arrays, but never infer a missing selection mode.
        if ($request->isMethod('GET') && ($input['target']['selection']['mode'] ?? null) === 'all') {
            if (! array_key_exists('excluded', $input['target']['selection'])) {
                $input['target']['selection']['excluded'] = [];
            }
        }
        $rules = [
            'target' => ['required', 'array'],
            'target.kind' => ['required', 'in:standalone,record,bulk'],
            'origin' => ['required', 'array'],
            'origin.page' => ['required', 'in:index,detail,edit'],
            'data' => ['sometimes', 'array'],
        ];
        $page = $input['origin']['page'] ?? null;
        $target = $input['target']['kind'] ?? null;
        if ($page === 'index') {
            $rules += ['origin.query' => ['required', 'array'], 'origin.query.filters' => ['required', 'string'], 'origin.query.sort' => ['nullable', 'string'], 'origin.query.per_page' => ['sometimes', 'required'], 'origin.query.page' => ['required', 'integer', 'min:1']];
        }
        if ($target === 'record') {
            $rules['target.recordKey'] = ['required', 'string'];
        } elseif ($target === 'bulk') {
            $rules['target.selection'] = ['required', 'array'];
        }
        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            $this->invalidInvocation(array_values($validator->errors()->all()));
        }
        $validated = $validator->validated();
        if ($page !== 'index' && $target !== 'record') {
            $this->invalidInvocation(['Record pages require a record target.']);
        }
        abort_if($relation !== null && ($relation->isManyToMany() && $page !== 'index'), 404);
        $subject = null;
        $table = null;
        if ($page === 'index') {
            $table = $collection?->tableDefinition($config) ?? $config->resource->table();
            $model = new ($config->resource->model());
            $definitions = match ($target) {
                'standalone' => $table->getStandaloneActions($model),
                'bulk' => $table->getBulkActions($model),
                default => $table->getRowActions($model),
            };
        } elseif ($page === 'detail') {
            $definitions = $config->resource->detail()->getActions(new ($config->resource->model()));
        } else {
            $subject = $relation?->record($validated['target']['recordKey'])
                ?? $this->context->record($request, $config, $validated['target']['recordKey']);
            $this->access->authorize('update', $subject);
            $context = new FormContext('edit', $subject, $request, $panel, $config, $relation);
            $definitions = $config->resource->editForm($context)->getActions($context);
        }
        foreach ($definitions as $definition) {
            $definition->assertContext($relation);
        }
        $definitions = $relation === null ? $definitions : Action::forRelated($definitions, $relation);
        $action = $definitions[(string) $request->route('action')] ?? null;
        abort_if($action === null || $action->isLink(), 404);
        $selection = null;
        try {
            if ($target === 'bulk') {
                $selection = ResourceSelection::fromArray($validated['target']['selection']);
            }
        } catch (InvalidArgumentException $exception) {
            $this->invalidInvocation([$exception->getMessage()]);
        }
        $criteria = null;
        if ($page === 'index') {
            $parameters = $validated['origin']['query'];
            foreach ($table->getFilters() as $filter) {
                $filter->validateModel(new ($config->resource->model()));
            }
            // Only Action payloads use null to represent the default sort.
            if (array_key_exists('sort', $parameters) && $parameters['sort'] === null) {
                unset($parameters['sort']);
            }
            $criteria = new TableQuery($table, $parameters);
            if (! $criteria->data->valid()) {
                $this->invalidInvocation(array_column($criteria->data->errors, 'message'));
            }
            $parameters = ['filters' => json_encode($criteria->data->filters, JSON_THROW_ON_ERROR), 'page' => $criteria->page];
            if ($criteria->data->requestedSort !== null) {
                $parameters['sort'] = $criteria->data->requestedSort;
            }
            if ($criteria->data->requestedPerPage !== null) {
                $parameters['per_page'] = $criteria->data->requestedPerPage;
            }
            $origin = ($relation?->url('index') ?? $this->context->url($panel, $config, 'index')).'?'.http_build_query($parameters);
        }
        if ($target === 'record' && $subject === null && ! ($action instanceof DetachAction || $action instanceof DissociateAction)) {
            $subject = $relation?->record($validated['target']['recordKey'], $action->includesTrashed())
                ?? $this->context->record($request, $config, $validated['target']['recordKey'], $action->includesTrashed());
        }
        if ($page !== 'index') {
            // Only record actions can originate on a persisted record page.
            abort_unless($subject instanceof Model, 400);
            if ($page === 'detail') {
                $this->access->authorize('view', $subject);
            }
            $operation = $page === 'detail' ? 'show' : 'edit';
            $origin = $relation?->url($operation, $subject) ?? $this->context->url($panel, $config, $operation, $subject);
        }
        $successOrigin = $page !== 'index' && $action->removesRecord()
            ? ($relation?->url('index') ?? $this->context->url($panel, $config, 'index')) : $origin;

        $input = [
            'target' => match ($target) {
                'bulk' => ['kind' => 'bulk', 'selection' => $selection->toArray()],
                'record' => ['kind' => 'record', 'recordKey' => $validated['target']['recordKey']],
                default => ['kind' => 'standalone'],
            },
            'origin' => ['page' => $page, ...($page === 'index' ? ['query' => $parameters] : [])],
        ];

        return new ActionInvocation($request, $panel, $config, $relation, $action, $subject, $origin, $successOrigin, $criteria, $selection, $input);
    }

    public function target(ActionInvocation $invocation): void
    {
        $request = $invocation->request;
        $relation = $invocation->relation;
        $config = $invocation->resource;
        $action = $invocation->action;
        $subject = $invocation->subject;
        $origin = $invocation->origin;
        $selection = $invocation->selection;
        $criteria = $invocation->criteria;
        $excluded = 0;
        if ($action instanceof RecordPickerAction) {
            return;
        }
        if ($action instanceof DetachAction && $selection === null) {
            $context = $relation ?? throw new \LogicException('Detach requires a relation.');
            $query = app(RelationQuery::class)->configured($context->relationship, $context->definition, $config, $request);
            $model = $query->getRelated();
            $subject = $query->where($model->qualifyColumn($model->getRouteKeyName()), $invocation->input['target']['recordKey'])->firstOrFail();
        }
        if ($action instanceof DissociateAction && $selection === null) {
            $subject = ($relation ?? throw new \LogicException('Dissociate requires a relation.'))->record($invocation->input['target']['recordKey']);
        }
        if ($selection !== null) {
            $query = $relation !== null
                ? app(RelationQuery::class)->configured($relation->relationship, $relation->definition, $config, $request)
                : $config->newQuery($request, true);
            if ($query instanceof Relation) {
                $selection->query($query->getQuery(), $criteria ?? throw new \LogicException('Bulk criteria are required.'));
                $records = $query->get();
            } else {
                $records = $selection->query($query, $criteria ?? throw new \LogicException('Bulk criteria are required.'))->get();
            }
            $resolvedKeys = $records->map(fn (Model $record) => (string) $record->getRouteKey())->all();
            abort_if(array_diff($selection->requiredKeys(), $resolvedKeys) !== [], 404);
            $records = $records->filter(fn (Model $record) => $action->appliesTo($record));
            if ($records->isEmpty()) {
                $this->reject($origin, __('laraloop::messages.no_records'), 422);
            }
            $allowed = [];
            foreach ($records as $record) {
                if (($action instanceof DetachAction && $relation !== null ? $this->access->relationshipDecision('detach', $relation->parent, $record) : $this->access->decision($action->ability($record), $record, $action->usesDefaultAuthorization()))->allowed()) {
                    $allowed[] = $record;
                } else {
                    $excluded++;
                }
            }
            if ($excluded > 0 && ! $action->skipsUnauthorized()) {
                $this->reject($origin, __('laraloop::messages.not_allowed'), 403);
            }
            $subject = new Collection($allowed);
            if ($subject->isEmpty()) {
                $this->reject($origin, __('laraloop::messages.no_authorized_records'), 422);
            }
        } else {
            if ($subject instanceof Model && ! $action->appliesTo($subject)) {
                $this->reject($origin, __('laraloop::messages.no_records'), 422);
            }
            $decision = $action instanceof DetachAction && $relation !== null && $subject instanceof Model ? $this->access->relationshipDecision('detach', $relation->parent, $subject) : $this->access->decision($action->ability($subject instanceof Model ? $subject : null), $subject instanceof Model ? $subject : $config->resource->model(), $action->usesDefaultAuthorization());
            if ($decision->denied()) {
                if ($decision->status() !== null) {
                    $decision->authorize();
                }
                $this->reject($origin, ResourceAccess::message($decision), 403);
            }
        }

        $invocation->subject = $subject;
        $invocation->excluded = $excluded;
    }

    /** @param list<string> $errors */
    private function invalidInvocation(array $errors): never
    {
        throw new ActionRejected(__('laraloop::messages.invalid_action'), 422, null, $errors);
    }

    private function reject(string $origin, string $message, int $status): never
    {
        throw new ActionRejected($message, $status, $origin);
    }
}
