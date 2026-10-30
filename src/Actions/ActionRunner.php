<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use InvalidArgumentException;
use Laraloop\Actions\Data\ActionFormData;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Notifications\Notification;
use Laraloop\Relations\RelationContext;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Selection\ResourceSelection;
use Throwable;

final class ActionRunner
{
    public function __construct(private readonly ResourceContext $context, private readonly ResourceAccess $access) {}

    public function prepare(Request $request): ActionFormData
    {
        [$action, $subject, , $excluded] = $this->resolve($request);
        abort_unless($action->hasForm(), 404);
        $form = $action->parameterForm($subject);

        return new ActionFormData($action->name, $form?->toData(new FormContext('action'), $action->initialValues($subject)), $action->dialogData($subject instanceof Model ? $subject : null, $form !== null), $excluded);
    }

    public function execute(Request $request): RedirectResponse
    {
        [$action, $subject, $origin, $excluded, $successOrigin] = $this->resolve($request);
        $flash = Inertia::getFlashed();
        try {
            $form = $action->parameterForm($subject);
            $data = $form?->validate(new FormContext('action'), $request->input('data', [])) ?? [];
            $response = $action->run($subject, $data);
            if ($response !== null && ! $response instanceof RedirectResponse) {
                throw new \LogicException('An action must return null or a RedirectResponse.');
            }
        } catch (Throwable $exception) {
            // Remove only feedback produced by this attempt, including before a partial failure.
            Inertia::pullFlashed();
            Inertia::flash($flash);
            if ($exception instanceof ValidationException) {
                return redirect($origin)->withErrors($exception->validator, 'laraloopAction');
            }
            throw $exception;
        }
        if (! isset(Inertia::getFlashed()['laraloop']['toast'])) {
            Notification::make($action->successText())->success()->toast();
        }
        if ($excluded > 0) {
            Notification::make(trans_choice('laraloop::messages.excluded_by_policy', $excluded, ['count' => $excluded]))->warning()->banner();
        }

        return $response ?? redirect($successOrigin);
    }

    /** @return array{Action, Model|Collection<int, Model>|null, string, int, string} */
    private function resolve(Request $request): array
    {
        $relation = $request->route('relation') !== null ? RelationContext::resolve($request) : null;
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
            $this->invalidInvocation($request, $validator->errors()->all());
        }
        $validated = $validator->validated();
        if ($page !== 'index' && $target !== 'record') {
            $this->invalidInvocation($request, ['Record pages require a record target.']);
        }
        abort_if($relation !== null && $target === 'standalone', 404);
        $subject = null;
        $table = null;
        if ($page === 'index') {
            $table = $relation?->definition->tableDefinition($config) ?? $config->resource->table();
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
        $definitions = $relation === null ? $definitions : Action::forRelated($definitions);
        $action = $definitions[(string) $request->route('action')] ?? null;
        abort_if($action === null || $action->isLink(), 404);
        $selection = null;
        try {
            if ($target === 'bulk') {
                $selection = ResourceSelection::fromArray($validated['target']['selection']);
            }
        } catch (InvalidArgumentException $exception) {
            $this->invalidInvocation($request, [$exception->getMessage()]);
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
                $this->invalidInvocation($request, array_column($criteria->data->errors, 'message'));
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
        if ($target === 'record' && $subject === null) {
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
        $excluded = 0;
        if ($selection !== null) {
            $query = $relation !== null
                ? app(RelationQuery::class)->configured($relation->relationship, $relation->definition, $config, $request)
                : $config->newQuery($request, true);
            $records = $selection->query($query, $criteria)->get();
            $resolvedKeys = $records->map(fn (Model $record) => (string) $record->getRouteKey())->all();
            abort_if(array_diff($selection->requiredKeys(), $resolvedKeys) !== [], 404);
            $records = $records->filter(fn (Model $record) => $action->appliesTo($record));
            if ($records->isEmpty()) {
                $this->reject($request, $origin, __('laraloop::messages.no_records'), 422);
            }
            $allowed = [];
            foreach ($records as $record) {
                if ($this->access->allows($action->ability($record), $record, $action->usesDefaultAuthorization())) {
                    $allowed[] = $record;
                } else {
                    $excluded++;
                }
            }
            if ($excluded > 0 && ! $action->skipsUnauthorized()) {
                $this->reject($request, $origin, __('laraloop::messages.not_allowed'), 403);
            }
            $subject = new Collection($allowed);
            if ($subject->isEmpty()) {
                $this->reject($request, $origin, __('laraloop::messages.no_authorized_records'), 422);
            }
        } else {
            if ($subject instanceof Model && ! $action->appliesTo($subject)) {
                $this->reject($request, $origin, __('laraloop::messages.no_records'), 422);
            }
            $decision = $this->access->decision($action->ability($subject instanceof Model ? $subject : null), $subject ?? $config->resource->model(), $action->usesDefaultAuthorization());
            if ($decision->denied()) {
                if ($decision->status() !== null) {
                    $decision->authorize();
                }
                $this->reject($request, $origin, ResourceAccess::message($decision), 403);
            }
        }

        $successOrigin = $page !== 'index' && $action->removesRecord()
            ? ($relation?->url('index') ?? $this->context->url($panel, $config, 'index')) : $origin;

        return [$action, $subject, $origin, $excluded, $successOrigin];
    }

    /** @param array<string> $errors */
    private function invalidInvocation(Request $request, array $errors): never
    {
        if ($request->isMethod('GET')) {
            throw new HttpResponseException(response()->json(['message' => __('laraloop::messages.invalid_action'), 'errors' => ['_action' => $errors]], 422));
        }
        abort(400, __('laraloop::messages.invalid_action'));
    }

    private function reject(Request $request, string $origin, string $message, int $status): never
    {
        if ($request->isMethod('GET')) {
            throw new HttpResponseException(response()->json(['message' => $message, ...($status === 422 ? ['errors' => ['_action' => [$message]]] : [])], $status));
        }
        throw new HttpResponseException(redirect($origin)->withErrors(['_action' => $message], 'laraloopAction'));
    }
}
