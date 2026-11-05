<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as EloquentBelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Concerns\HasRelationOptions;
use Laraloop\Forms\Contracts\PersistsRelationship;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Relations\BelongsToManyQuery;

class BelongsToMany extends Field implements PersistsRelationship, ProvidesOptions
{
    use HasRelationOptions;

    private const RELATION_NAME = 'BelongsToMany';

    public function type(): string
    {
        return 'belongs-to-many';
    }

    /** @return EloquentBelongsToMany<Model, Model> */
    public function relationship(Model $record): EloquentBelongsToMany
    {
        $name = $this->name;
        $relation = method_exists($record, $name) ? $record->{$name}() : null;
        if (! $relation instanceof EloquentBelongsToMany || $relation instanceof MorphToMany) {
            throw new InvalidArgumentException('Field '.$name.' requires an ordinary Eloquent BelongsToMany.');
        }
        if ($record->getConnection() !== $relation->getRelated()->getConnection() || $record->getConnection() !== $relation->getQuery()->getConnection()) {
            throw new InvalidArgumentException('BelongsToMany requires the source connection.');
        }

        return $relation;
    }

    private function queryContext(?FormContext $context): BelongsToManyQuery
    {
        return new BelongsToManyQuery($this, $context);
    }

    /** @return list<string> */
    public function resolve(Model $record): array
    {
        $relation = $this->relationship($record);
        if (! $record->exists) {
            return [];
        }
        $ids = $relation->newPivotStatement()->where($relation->getForeignPivotKeyName(), $record->getAttribute($relation->getParentKeyName()))
            ->pluck($relation->getRelatedPivotKeyName())->map(fn ($id) => (string) $id)->all();
        sort($ids, SORT_STRING);

        return $ids;
    }

    public function prepareValue(mixed $value): mixed
    {
        return $value ?? [];
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        $this->queryContext($context);

        return ['bail', new class implements ValidationRule
        {
            public bool $implicit = true;

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if (is_string($value)) {
                    $fail('validation.array')->translate();
                }
            }
        }, 'array', 'list', function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value) || ! array_is_list($value)) {
                return;
            }
            $seen = [];
            foreach ($value as $id) {
                if (! is_string($id) || trim($id) === '' || preg_match('/^\s*$/u', $id) === 1 || in_array($id, $seen, true)) {
                    $fail(__('laraloop::messages.invalid_selected', ['attribute' => $this->getLabel()]));

                    return;
                }
                $seen[] = $id;
            }
        }];
    }

    public function fill(Model $record, mixed $value): void
    {
        // Relationship values are persisted only after the source model succeeds.
    }

    public function persistRelationship(FormContext $context, mixed $value): void
    {
        $source = $this->queryContext($context);
        assert($context->record !== null);
        $current = $this->resolve($context->record);
        $requested = $value ?? [];
        foreach (['attach' => array_diff($requested, $current), 'detach' => array_diff($current, $requested)] as $operation => $ids) {
            if ($ids === []) {
                continue;
            }
            $targets = $source->allowed() ? $source->query($operation === 'attach')
                ->whereIn($source->relationship->getQualifiedRelatedKeyName(), $ids)->get()->keyBy($source->relationship->getRelatedKeyName()) : collect();
            foreach ($ids as $id) {
                $target = $targets->get($id);
                if ($target === null) {
                    throw ValidationException::withMessages([$this->name => __('laraloop::messages.invalid_selected', ['attribute' => $this->getLabel()])]);
                }
                $decision = app(ResourceAccess::class)->relationshipDecision($operation, $context->record, $target);
                if ($decision->denied()) {
                    throw ValidationException::withMessages([$this->name => ResourceAccess::message($decision)]);
                }
            }
        }
        $source->relationship->sync($requested);
        $context->record->unsetRelation($this->name);
    }

    protected function props(?FormContext $context = null): array
    {
        $source = $this->queryContext($context);
        assert($context !== null && $context->record !== null && $context->panel !== null && $context->resource !== null);
        $ids = $this->resolve($context->record);
        $records = $ids !== [] && $source->allowed() ? $source->query(false)->whereIn($source->relationship->getQualifiedRelatedKeyName(), $ids)->get()->keyBy($source->relationship->getRelatedKeyName()) : collect();
        $selected = array_map(fn (string $id) => ($record = $records->get($id)) === null
            ? ['id' => $id, 'label' => __('laraloop::messages.record_unavailable')]
            : $this->option($record, $source->relationship->getRelatedKeyName()), $ids);

        return [
            ...$this->relationOptionProps($context),
            'selectedOptions' => $selected,
        ];
    }

    public function options(FormContext $context, string $query): array
    {
        $source = $this->queryContext($context);
        $source->authorize();
        $query = trim($query);
        if (($query === '' && ! $this->hasEntriesOnFocus) || ($query !== '' && mb_strlen($query) < $this->minQueryLength)) {
            return [];
        }
        $builder = $source->query();
        $title = $builder->getModel()->qualifyColumn($this->getTitleAttribute());
        if ($query !== '') {
            $builder->where($title, 'like', '%'.$query.'%');
        }

        return array_values($builder->orderBy($title)->orderBy($source->relationship->getQualifiedRelatedKeyName())->limit($this->optionsLimit)->get()
            ->map(fn (Model $record) => $this->option($record, $source->relationship->getRelatedKeyName()))->all());
    }
}
