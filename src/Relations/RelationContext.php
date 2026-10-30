<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany as EloquentHasMany;
use Illuminate\Http\Request;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;

/** @internal One resolved HasMany origin, shared by reads, forms and navigation. */
final readonly class RelationContext
{
    /** @param EloquentHasMany<Model, Model> $relationship */
    private function __construct(
        public Request $request,
        public Panel $panel,
        public ResourceConfiguration $parentResource,
        public Model $parent,
        public HasMany $definition,
        public ResourceConfiguration $resource,
        public EloquentHasMany $relationship,
    ) {}

    public static function resolve(Request $request): self
    {
        $resources = app(ResourceContext::class);
        $access = app(ResourceAccess::class);
        [$panel, $config] = $resources->resolve($request);
        $parent = $resources->record($request, $config, (string) $request->route('record'));
        $access->authorize('view', $parent);
        $definition = $config->resource->relationDefinitions()[(string) $request->route('relation')] ?? null;
        abort_if($definition === null, 404);
        $child = app(PanelRegistry::class)->resolveResource($panel->key(), $definition->resourceClass(), $definition->registration());
        $access->authorize('viewAny', $child->resource->model());

        return new self($request, $panel, $config, $parent, $definition, $child,
            app(RelationQuery::class)->relationship($definition, $parent, $child));
    }

    public function record(string $key, bool $includeTrashed = false): Model
    {
        $query = app(RelationQuery::class)->configured($this->relationship, $this->definition, $this->resource, $this->request);

        return app(ResourceContext::class)->recordFromQuery($query, $key, $includeTrashed);
    }

    public function make(): Model
    {
        return $this->relationship->make();
    }

    public function save(Model $record): bool
    {
        return $this->relationship->save($record) !== false;
    }

    /** @param array<string, mixed> $extra */
    public function url(string $operation, ?Model $record = null, array $extra = []): string
    {
        $parameters = ['record' => $this->parent->getRouteKey(), 'relation' => $this->definition->name];
        if ($record !== null) {
            $parameters['relatedRecord'] = $record->getRouteKey();
        }

        return route($this->parentResource->routeName($this->panel->key(), $operation === 'index' ? 'relation' : 'relation.'.$operation), [...$parameters, ...$extra], false);
    }

    /** @return array{label: string, url: string} */
    public function back(): array
    {
        return ['label' => $this->definition->getLabel(), 'url' => $this->url('index')];
    }

    public function formKey(): string
    {
        return $this->parentResource->key().'|'.$this->parent->getRouteKey().'|'.$this->definition->name;
    }

    public function isInverse(BelongsTo $field, Model $record): bool
    {
        $inverse = $field->relationship($record);
        $model = $inverse->getRelated();

        return $this->parent instanceof ($model::class)
            && $this->parent->getTable() === $model->getTable()
            && $this->parent->getConnection()->getName() === $model->getConnection()->getName()
            && $inverse->getForeignKeyName() === $this->relationship->getForeignKeyName()
            && $inverse->getOwnerKeyName() === $this->relationship->getLocalKeyName();
    }

    /** @return list<BelongsTo> */
    private function inverseFields(Form $form, FormContext $context): array
    {
        $record = $context->record ?? throw new \LogicException('Related forms require a record.');

        return array_values(array_filter($form->fields($context), fn ($field) => $field instanceof BelongsTo && $this->isInverse($field, $record)));
    }

    public function createDecision(?Form $form = null, ?FormContext $context = null): Response
    {
        $access = app(ResourceAccess::class);
        $decision = $access->decision('create', $this->resource->resource->model());
        if ($decision->denied()) {
            return $decision;
        }
        $decision = $access->additionDecision($this->parent, $this->resource->resource->model());
        if ($decision->denied()) {
            return $decision;
        }
        $context ??= new FormContext('create', $this->make(), $this->request, $this->panel, $this->resource, $this);
        $form ??= $this->resource->resource->createForm($context);
        foreach ($this->inverseFields($form, $context) as $field) {
            if (! $field->allowsFixedParent($context)) {
                return Response::deny(__('laraloop::messages.not_allowed'));
            }
        }

        return Response::allow();
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function normalize(Form $form, FormContext $context, array $input): array
    {
        foreach ($this->inverseFields($form, $context) as $field) {
            $input[$field->name] = (string) $this->relationship->getParentKey();
        }

        return $input;
    }
}
