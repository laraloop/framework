<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo as EloquentBelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Forms\BelongsToQuery;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Resources\Resource;

class BelongsTo extends Field implements ProvidesOptions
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
        return 'belongs-to';
    }

    /** @param class-string<resource> $class */
    public function resource(string $class, ?string $registration = null): static
    {
        if (! is_subclass_of($class, Resource::class)) {
            throw new InvalidArgumentException('BelongsTo requires a Resource class.');
        }
        $this->resourceClass = $class;
        $this->registration = $registration;

        return $this;
    }

    /** @return class-string<resource> */
    public function resourceClass(): string
    {
        return $this->resourceClass ?? throw new InvalidArgumentException('Missing BelongsTo Resource.');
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
        return $this->titleAttribute ?? throw new InvalidArgumentException('Missing BelongsTo title attribute.');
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
            throw new InvalidArgumentException('BelongsTo attributes must be plain column names.');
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

    /** @return EloquentBelongsTo<Model, Model> */
    public function relationship(Model $record): EloquentBelongsTo
    {
        $name = $this->name;
        $relation = Relation::noConstraints(fn () => method_exists($record, $name) ? $record->{$name}() : null);
        if (! $relation instanceof EloquentBelongsTo || $relation instanceof MorphTo) {
            throw new InvalidArgumentException('Field '.$name.' requires an Eloquent BelongsTo, excluding MorphTo.');
        }

        return $relation;
    }

    private function queryContext(?FormContext $context): BelongsToQuery
    {
        if ($context === null) {
            throw new InvalidArgumentException('BelongsTo requires a FormContext.');
        }

        return new BelongsToQuery($this, $context);
    }

    public function prepareValue(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    public function resolve(Model $record): ?string
    {
        return $this->prepareValue($record->getAttribute($this->relationship($record)->getForeignKeyName()));
    }

    private function unchanged(Model $record, mixed $value): bool
    {
        $persisted = $record->getRawOriginal($this->relationship($record)->getForeignKeyName());

        return $record->exists && $persisted !== null && is_string($value) && (string) $persisted === $value;
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        $query = $this->queryContext($context);

        return ['string', function (string $attribute, mixed $value, Closure $fail) use ($query, $context): void {
            if ($context?->operation === 'edit' && $context->record !== null && $this->unchanged($context->record, $value)) {
                return;
            }
            $candidate = is_string($value) && $query->allowed()
                ? $query->query()->where($query->relationship->getQualifiedOwnerKeyName(), $value)->first() : null;
            if ($candidate === null) {
                $fail(__('laraloop::messages.invalid_selected', ['attribute' => $this->getLabel()]));

                return;
            }
            // Related already authorizes the concrete parent; the inverse may load its base model.
            if ($context !== null && $this->isFixed($context)) {
                return;
            }
            $decision = app(ResourceAccess::class)->additionDecision($candidate, $query->relationship->getChild()::class);
            if ($decision->denied()) {
                $fail(ResourceAccess::message($decision));
            }
        }];
    }

    /** @internal Verify a fixed Create parent without interpreting application validation rules. */
    public function allowsFixedParent(FormContext $context): bool
    {
        $query = $this->queryContext($context);

        return $query->allowed() && $query->query()->where($query->relationship->getQualifiedOwnerKeyName(), $this->resolve($query->relationship->getChild()))->exists();
    }

    private function isFixed(FormContext $context): bool
    {
        return $context->record !== null && ($context->relation?->isInverse($this, $context->record) ?? false);
    }

    public function fill(Model $record, mixed $value): void
    {
        if ($this->unchanged($record, $value)) {
            return;
        }
        $relationship = $this->relationship($record);
        if ($value === null) {
            $relationship->dissociate();
        } else {
            $relationship->associate($value);
        }
    }

    /** @return array{id: string, label: string, auxiliaryData?: array{description: string}} */
    private function option(Model $record, string $ownerKey): array
    {
        $title = $record->getAttribute($this->getTitleAttribute());
        $description = $this->descriptionAttribute === null ? null : $record->getAttribute($this->descriptionAttribute);
        if (! is_string($title) || ($description !== null && ! is_string($description))) {
            throw new InvalidArgumentException('BelongsTo title must be text and description text or null.');
        }
        $item = ['id' => (string) $record->getAttribute($ownerKey), 'label' => $title];
        if ($description !== null) {
            $item['auxiliaryData'] = ['description' => $description];
        }

        return $item;
    }

    protected function props(?FormContext $context = null): array
    {
        $query = $this->queryContext($context);
        // queryContext rejects incomplete and non-Resource contexts.
        assert($context !== null && $context->record !== null && $context->panel !== null && $context->resource !== null);
        $value = $this->resolve($context->record);
        $selected = null;
        if ($value !== null) {
            $record = $query->allowed() ? $query->query($context->operation !== 'edit')->where($query->relationship->getQualifiedOwnerKeyName(), $value)->first() : null;
            $selected = $record === null ? ['id' => $value, 'label' => __('laraloop::messages.record_unavailable')] : $this->option($record, $query->relationship->getOwnerKeyName());
        }
        $parameters = ['field' => $this->name, 'operation' => $context->operation];
        if ($context->operation === 'edit') {
            $parameters['record'] = $context->record->getRouteKey();
        }

        if ($context->relation !== null) {
            unset($parameters['record']);
            if ($context->operation === 'edit') {
                $parameters['related_record'] = $context->record->getRouteKey();
            }
        }

        return [
            'optionsUrl' => $context->relation?->url('fields.options', extra: $parameters)
                ?? route($context->resource->routeName($context->panel->key(), 'fields.options'), $parameters, false),
            'isDisabled' => $this->isFixed($context),
            'selectedOption' => $selected,
            'placeholder' => $this->placeholder ?? __('laraloop::messages.search_placeholder'),
            'minQueryLength' => $this->minQueryLength,
            'debounceMs' => $this->debounceMs,
            'maxMenuItems' => $this->optionsLimit,
            'hasEntriesOnFocus' => $this->hasEntriesOnFocus,
        ];
    }

    public function options(FormContext $context, string $query): array
    {
        if ($this->isFixed($context)) {
            return [];
        }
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

        return array_values($builder->orderBy($title)->orderBy($source->relationship->getQualifiedOwnerKeyName())->limit($this->optionsLimit)->get()
            ->map(fn (Model $record) => $this->option($record, $source->relationship->getOwnerKeyName()))->all());
    }
}
