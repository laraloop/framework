<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laraloop\Relations\RelationContext;

/** @internal Candidate scope shared by list, files and submission. */
final readonly class RelationCandidates
{
    public function __construct(public RelationContext $relation, public RecordPickerAction $action) {}

    /** @return Builder<Model> */
    public function query(bool $excludeCurrent = false): Builder
    {
        $context = $this->relation;
        $relationship = $context->relationship;
        $query = $context->resource->newQuery($context->request);
        $this->action->applyQuery($query, $context->request);
        if ($this->action instanceof AssociateAction) {
            $relationship = $context->hasMany();
            $model = $query->getModel();
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true) && method_exists($model, 'getQualifiedDeletedAtColumn')) {
                $query->whereNull($model->getQualifiedDeletedAtColumn());
            }
            if ($excludeCurrent) {
                $foreignKey = $relationship->getQualifiedForeignKeyName();
                $query->where(fn (Builder $query) => $query->whereNull($foreignKey)->orWhere($foreignKey, '!=', $relationship->getParentKey()));
            }
        } else {
            abort_unless($relationship instanceof BelongsToMany, 404);
            if ($excludeCurrent) {
                $query->whereNotIn($relationship->getQualifiedRelatedKeyName(), $relationship->newPivotQuery()->select($relationship->getRelatedPivotKeyName()));
            }
        }

        return $query;
    }
}
