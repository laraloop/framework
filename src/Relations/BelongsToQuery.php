<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo as EloquentBelongsTo;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;

/** @internal Request-local composition of the native relation and registered Resource query. */
final class BelongsToQuery
{
    /** @var EloquentBelongsTo<Model, Model> */
    public readonly EloquentBelongsTo $relationship;

    private readonly ResourceConfiguration $target;

    private readonly Request $request;

    public function __construct(private readonly BelongsTo $field, FormContext $context)
    {
        if (! in_array($context->operation, ['create', 'edit'], true) || $context->record === null || $context->request === null || $context->panel === null || $context->resource === null) {
            throw new InvalidArgumentException('BelongsTo requires a Resource Create/Edit context.');
        }
        $this->request = $context->request;
        $this->target = app(PanelRegistry::class)->resolveResource($context->panel->key(), $field->resourceClass(), $field->registration());
        $this->relationship = $field->relationship($context->record);
        if ($this->relationship->getRelated()::class !== $this->target->resource->model()) {
            throw new InvalidArgumentException('BelongsTo target model does not match its Resource.');
        }
        $field->getTitleAttribute();
    }

    public function allowed(): bool
    {
        return app(ResourceAccess::class)->allows('viewAny', $this->target->resource->model());
    }

    public function authorize(): void
    {
        app(ResourceAccess::class)->authorize('viewAny', $this->target->resource->model());
    }

    /** @return Builder<Model> */
    public function query(bool $candidates = true): Builder
    {
        $query = clone $this->relationship->getQuery();
        $this->target->applyQuery($query, $this->request);
        if ($candidates) {
            $this->field->applyQuery($query, $this->request);
        }

        return $query;
    }
}
