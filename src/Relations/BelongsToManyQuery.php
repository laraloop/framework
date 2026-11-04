<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use InvalidArgumentException;
use Laraloop\Forms\Fields\BelongsToMany as Field;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;

/** @internal Catalog queries are deliberately independent of current pivot membership. */
final readonly class BelongsToManyQuery
{
    /** @var BelongsToMany<Model, Model> */
    public BelongsToMany $relationship;

    private ResourceConfiguration $target;

    /** @var Builder<Model> */
    private Builder $catalog;

    public function __construct(private Field $field, private ?FormContext $context)
    {
        if ($context === null || ! in_array($context->operation, ['create', 'edit'], true) || $context->record === null || $context->request === null || $context->panel === null || $context->resource === null) {
            throw new InvalidArgumentException('BelongsToMany requires a Resource Create/Edit context.');
        }
        $this->relationship = $field->relationship($context->record);
        $this->target = app(PanelRegistry::class)->resolveResource($context->panel->key(), $field->resourceClass(), $field->registration());
        if ($this->relationship->getRelated()::class !== $this->target->resource->model()) {
            throw new InvalidArgumentException('BelongsToMany target model does not match its Resource.');
        }
        $field->getTitleAttribute();
        $this->catalog = $this->target->newQuery($context->request);
        if ($this->catalog->getConnection() !== $context->record->getConnection()) {
            throw new InvalidArgumentException('BelongsToMany requires the source connection.');
        }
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
        assert($this->context?->request !== null && $this->context->record !== null);
        $query = clone $this->catalog;
        if ($candidates) {
            $this->field->applyQuery($query, $this->context->request);
        }

        if ($query->getConnection() !== $this->context->record->getConnection()) {
            throw new InvalidArgumentException('BelongsToMany requires the source connection.');
        }

        return $query;
    }
}
