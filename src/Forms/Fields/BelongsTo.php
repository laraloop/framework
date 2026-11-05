<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo as EloquentBelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;
use Laraloop\Forms\Concerns\HasRelationOptions;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\FormContext;
use Laraloop\Http\ResourceAccess;
use Laraloop\Relations\BelongsToQuery;

class BelongsTo extends Field implements ProvidesOptions
{
    use HasRelationOptions;

    private const RELATION_NAME = 'BelongsTo';

    public function type(): string
    {
        return 'belongs-to';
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

        return [
            ...$this->relationOptionProps($context),
            'isDisabled' => $this->isFixed($context),
            'selectedOption' => $selected,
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
