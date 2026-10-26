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
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Selection\ResourceSelection;
use Throwable;

final class ActionRunner
{
    public function __construct(private readonly ResourceContext $context, private readonly ResourceAccess $access) {}

    public function prepare(Request $request): ActionFormData
    {
        [$action, $subject, , $excluded] = $this->resolve($request);
        $form = $action->parameterForm($subject);
        abort_if($form === null, 404);

        return new ActionFormData($action->name, $form->toData(new FormContext('action'), $action->initialValues($subject)), $excluded);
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
            Notification::make(__(':count records excluded by authorization.', ['count' => $excluded]))->warning()->banner();
        }

        return $response ?? redirect($successOrigin);
    }

    /** @return array{Action, Model|Collection<int, Model>|null, string, int, string} */
    private function resolve(Request $request): array
    {
        [$panel, $config] = $this->context->resolve($request);
        $definitions = $config->resource->actionDefinitions();
        $action = $definitions[(string) $request->route('action')] ?? null;
        abort_if($action === null || $action->isLink(), 404);
        $input = $request->isMethod('GET') ? $request->query() : $request->all();
        // GET serializers omit empty arrays, but never infer a missing selection mode.
        if ($request->isMethod('GET') && ($input['target']['selection']['mode'] ?? null) === 'all') {
            foreach (['included', 'excluded'] as $list) {
                if (! array_key_exists($list, $input['target']['selection'])) {
                    $input['target']['selection'][$list] = [];
                }
            }
        }
        $rules = [
            'target' => ['required', 'array'],
            'target.kind' => ['required', 'in:'.$action->target()],
            'origin' => ['required', 'array'],
            'origin.page' => ['required', 'in:'.implode(',', $action->pages())],
            'data' => ['sometimes', 'array'],
        ];
        $page = $input['origin']['page'] ?? null;
        if ($page === 'index') {
            $rules += ['origin.query' => ['required', 'array'], 'origin.query.filters' => ['required', 'string'], 'origin.query.sort' => ['nullable', 'string'], 'origin.query.per_page' => ['sometimes', 'required'], 'origin.query.selection' => ['sometimes', 'string'], 'origin.query.page' => ['required', 'integer', 'min:1']];
        }
        if ($action->target() === 'record') {
            $rules['target.recordKey'] = ['required', 'string'];
        } elseif ($action->target() === 'bulk') {
            $rules['target.selection'] = ['required', 'array'];
        }
        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            $this->invalidInvocation($request, $validator->errors()->all());
        }
        $validated = $validator->validated();
        $selection = null;
        $selectionView = null;
        try {
            if ($action->target() === 'bulk') {
                $selection = ResourceSelection::fromArray($validated['target']['selection']);
            }
            if (array_key_exists('selection', $validated['origin']['query'] ?? [])) {
                $selectionView = ResourceSelection::fromJson($validated['origin']['query']['selection']);
            }
        } catch (InvalidArgumentException $exception) {
            $this->invalidInvocation($request, [$exception->getMessage()]);
        }
        $criteria = null;
        $subject = null;
        if ($action->target() === 'record') {
            $subject = $this->context->record($request, $config, $validated['target']['recordKey']);
        }
        if ($page === 'index') {
            $parameters = $validated['origin']['query'];
            $criteria = TableQuery::fromParameters($config->resource->table(), $parameters);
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
            $successParameters = $parameters;
            if ($selectionView !== null) {
                $parameters['selection'] = json_encode($selectionView->toArray(), JSON_THROW_ON_ERROR);
                $successParameters['page'] = 1;
            }
            $origin = $this->context->url($panel, $config, 'index').'?'.http_build_query($parameters);
            $successOrigin = $this->context->url($panel, $config, 'index').'?'.http_build_query($successParameters);
        } else {
            // Only record actions can originate on a persisted record page.
            abort_unless($subject instanceof Model, 400);
            $this->access->authorize($page === 'detail' ? 'view' : 'update', $subject);
            $origin = $this->context->url($panel, $config, $page === 'detail' ? 'show' : 'edit', $subject);
            $successOrigin = $origin;
        }
        $excluded = 0;
        if ($selection !== null) {
            if ($criteria === null) {
                $this->invalidInvocation($request, ['Bulk actions require Index criteria.']);
            }
            $records = $selection->query($config, $request, $criteria)->get();
            $resolvedKeys = $records->map(fn (Model $record) => (string) $record->getRouteKey())->all();
            abort_if(array_diff($selection->requiredKeys(), $resolvedKeys) !== [], 404);
            $allowed = [];
            foreach ($records as $record) {
                if ($this->access->allows($action->ability(), $record, $action->usesDefaultAuthorization())) {
                    $allowed[] = $record;
                } else {
                    $excluded++;
                }
            }
            if ($excluded > 0 && ! $action->skipsUnauthorized()) {
                $this->reject($request, $origin, __('Not allowed'), 403);
            }
            $subject = new Collection($allowed);
            if ($subject->isEmpty()) {
                $this->reject($request, $origin, __('No authorized records to process.'), 422);
            }
        } else {
            $decision = $this->access->decision($action->ability(), $subject ?? $config->resource->model(), $action->usesDefaultAuthorization());
            if ($decision->denied()) {
                if ($decision->status() !== null) {
                    $decision->authorize();
                }
                $this->reject($request, $origin, ResourceAccess::message($decision), 403);
            }
        }

        return [$action, $subject, $origin, $excluded, $successOrigin];
    }

    /** @param array<string> $errors */
    private function invalidInvocation(Request $request, array $errors): never
    {
        if ($request->isMethod('GET')) {
            throw new HttpResponseException(response()->json(['message' => __('Invalid action invocation.'), 'errors' => ['_action' => $errors]], 422));
        }
        abort(400, __('Invalid action invocation.'));
    }

    private function reject(Request $request, string $origin, string $message, int $status): never
    {
        if ($request->isMethod('GET')) {
            throw new HttpResponseException(response()->json(['message' => $message, ...($status === 422 ? ['errors' => ['_action' => [$message]]] : [])], $status));
        }
        throw new HttpResponseException(redirect($origin)->withErrors(['_action' => $message], 'laraloopAction'));
    }
}
