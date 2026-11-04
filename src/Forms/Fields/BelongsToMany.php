<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as EloquentBelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Contracts\PersistsRelationship;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Relations\BelongsToManyQuery;
use Laraloop\Resources\Resource;

class BelongsToMany extends Field implements PersistsRelationship, ProvidesOptions
{
    /** @var class-string<resource>|null */
    private ?string $resourceClass = null;

    private ?string $registration = null;

    private ?string $titleAttribute = null;

    private ?string $descriptionAttribute = null;

    private ?string $placeholder = null;

    private int $minQueryLength = 1;

    private int $debounceMs = 150;

    private int $optionsLimit = 10;

    private bool $hasEntriesOnFocus = false;

    /** @var (Closure(Builder<Model>, Request): mixed)|null */
    private ?Closure $queryCallback = null;

    public function type(): string
    {
        return 'belongs-to-many';
    }

    /** @param class-string<resource> $class */
    public function resource(string $class, ?string $registration = null): static
    {
        if (! is_subclass_of($class, Resource::class)) {
            throw new InvalidArgumentException('BelongsToMany requires a Resource class.');
        }
        $this->resourceClass = $class;
        $this->registration = $registration;

        return $this;
    }

    /** @return class-string<resource> */
    public function resourceClass(): string
    {
        return $this->resourceClass ?? throw new InvalidArgumentException('Missing BelongsToMany Resource.');
    }

    public function registration(): ?string
    {
        return $this->registration;
    }

    public function titleAttribute(string $attribute): static
    {
        $this->assertAttribute($attribute);
        $this->titleAttribute = $attribute;

        return $this;
    }

    public function getTitleAttribute(): string
    {
        return $this->titleAttribute ?? throw new InvalidArgumentException('Missing BelongsToMany title attribute.');
    }

    public function descriptionAttribute(string $attribute): static
    {
        $this->assertAttribute($attribute);
        $this->descriptionAttribute = $attribute;

        return $this;
    }

    private function assertAttribute(string $attribute): void
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $attribute)) {
            throw new InvalidArgumentException('BelongsToMany attributes must be plain column names.');
        }
    }

    public function placeholder(string $text): static
    {
        $this->placeholder = $text;

        return $this;
    }

    public function minQueryLength(int $length): static
    {
        if ($length < 1) {
            throw new InvalidArgumentException('minQueryLength must be positive.');
        }
        $this->minQueryLength = $length;

        return $this;
    }

    public function debounceMs(int $milliseconds): static
    {
        if ($milliseconds < 0) {
            throw new InvalidArgumentException('debounceMs cannot be negative.');
        }
        $this->debounceMs = $milliseconds;

        return $this;
    }

    public function optionsLimit(int $limit): static
    {
        if ($limit < 1) {
            throw new InvalidArgumentException('optionsLimit must be positive.');
        }
        $this->optionsLimit = $limit;

        return $this;
    }

    public function hasEntriesOnFocus(bool $enabled = true): static
    {
        $this->hasEntriesOnFocus = $enabled;

        return $this;
    }

    /**
     * Customize the native builder after the Resource common query; return value ignored.
     * Group orWhere clauses with where(function (...) { ... }) to preserve other conditions.
     *
     * @param  Closure(Builder<Model>, Request): mixed  $callback
     */
    public function query(Closure $callback): static
    {
        $this->queryCallback = $callback;

        return $this;
    }

    /** @param Builder<Model> $query */
    public function applyQuery(Builder $query, Request $request): void
    {
        if ($this->queryCallback !== null) {
            ($this->queryCallback)($query, $request);
        }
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

    /** @return array{id: string, label: string, auxiliaryData?: array{description: string}} */
    private function option(Model $record, string $key): array
    {
        $title = $record->getAttribute($this->getTitleAttribute());
        $description = $this->descriptionAttribute === null ? null : $record->getAttribute($this->descriptionAttribute);
        if (! is_string($title) || ($description !== null && ! is_string($description))) {
            throw new InvalidArgumentException('BelongsToMany title must be text and description text or null.');
        }
        $item = ['id' => (string) $record->getAttribute($key), 'label' => $title];
        if ($description !== null) {
            $item['auxiliaryData'] = ['description' => $description];
        }

        return $item;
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
        $parameters = ['field' => $this->name, 'operation' => $context->operation];
        if ($context->operation === 'edit') {
            $parameters[$context->relation === null ? 'record' : 'related_record'] = $context->record->getRouteKey();
        }

        return [
            'optionsUrl' => $context->relation?->url('fields.options', extra: $parameters)
                ?? route($context->resource->routeName($context->panel->key(), 'fields.options'), $parameters, false),
            'selectedOptions' => $selected,
            'placeholder' => $this->placeholder ?? __('laraloop::messages.search_placeholder'),
            'minQueryLength' => $this->minQueryLength,
            'debounceMs' => $this->debounceMs,
            'maxMenuItems' => $this->optionsLimit,
            'hasEntriesOnFocus' => $this->hasEntriesOnFocus,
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
