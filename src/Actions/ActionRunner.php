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
use Laraloop\Actions\Data\ActionFormData;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Notifications\Notification;
use Laraloop\Tables\Query\TableQuery;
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
        [$action, $subject, $origin, $excluded] = $this->resolve($request);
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

        return $response ?? redirect($origin);
    }

    /** @return array{Action, Model|Collection<int, Model>|null, string, int} */
    private function resolve(Request $request): array
    {
        [$panel, $config] = $this->context->resolve($request);
        $definitions = $config->resource->actionDefinitions();
        $action = $definitions[(string) $request->route('action')] ?? null;
        abort_if($action === null || $action->isLink(), 404);
        $input = $request->isMethod('GET') ? $request->query() : $request->all();
        // Query-string serializers omit empty arrays; absence here means no exclusions,
        // never absence of the required confirmed filters or a request to select all.
        if ($request->isMethod('GET') && ($input['target']['selection']['mode'] ?? null) === 'all' && ! isset($input['target']['selection']['excluded'])) {
            $input['target']['selection']['excluded'] = [];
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
            $rules += ['origin.query' => ['required', 'array'], 'origin.query.filters' => ['required', 'string'], 'origin.query.sort' => ['nullable', 'string'], 'origin.query.page' => ['required', 'integer', 'min:1']];
        }
        if ($action->target() === 'record') {
            $rules['target.recordKey'] = ['required', 'string'];
        } elseif ($action->target() === 'bulk') {
            $rules += ['target.selection' => ['required', 'array'], 'target.selection.mode' => ['required', 'in:ids,all']];
            $mode = $input['target']['selection']['mode'] ?? null;
            $list = $mode === 'all' ? 'excluded' : 'ids';
            $rules['target.selection.'.$list] = ['present', 'array', 'list'];
            $rules['target.selection.'.$list.'.*'] = ['required', 'string'];
        }
        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            $this->invalidInvocation($request, $validator->errors()->all());
        }
        $validated = $validator->validated();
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
            $origin = $this->context->url($panel, $config, 'index').'?'.http_build_query($parameters);
        } else {
            // Only record actions can originate on a persisted record page.
            abort_unless($subject instanceof Model, 400);
            $this->access->authorize($page === 'detail' ? 'view' : 'update', $subject);
            $origin = $this->context->url($panel, $config, $page === 'detail' ? 'show' : 'edit', $subject);
        }
        $excluded = 0;
        if ($action->target() === 'bulk') {
            $selection = $validated['target']['selection'];
            $all = $selection['mode'] === 'all';
            $query = $config->newQuery($request, $all);
            $key = $query->getModel()->qualifyColumn($query->getModel()->getRouteKeyName());
            if ($all) {
                $criteria?->apply($query);
                $query->whereNotIn($key, array_unique($selection['excluded']));
            } else {
                $ids = array_values(array_unique($selection['ids']));
                $query->whereIn($key, $ids);
            }
            $records = $query->get();
            if (! $all && $records->count() !== count($ids)) {
                abort(404);
            }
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

        return [$action, $subject, $origin, $excluded];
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
