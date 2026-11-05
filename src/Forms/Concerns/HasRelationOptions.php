<?php

declare(strict_types=1);

namespace Laraloop\Forms\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;
use Laraloop\Resources\Resource;

/** @internal Shared lookup configuration; query scope and persistence remain Field-specific. */
trait HasRelationOptions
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

    /** @param class-string<resource> $class */
    public function resource(string $class, ?string $registration = null): static
    {
        if (! is_subclass_of($class, Resource::class)) {
            throw new InvalidArgumentException(self::RELATION_NAME.' requires a Resource class.');
        }
        $this->resourceClass = $class;
        $this->registration = $registration;

        return $this;
    }

    /** @return class-string<resource> */
    public function resourceClass(): string
    {
        return $this->resourceClass ?? throw new InvalidArgumentException('Missing '.self::RELATION_NAME.' Resource.');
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
        return $this->titleAttribute ?? throw new InvalidArgumentException('Missing '.self::RELATION_NAME.' title attribute.');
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
            throw new InvalidArgumentException(self::RELATION_NAME.' attributes must be plain column names.');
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

    /** @return array{id: string, label: string, auxiliaryData?: array{description: string}} */
    private function option(Model $record, string $ownerKey): array
    {
        $title = $record->getAttribute($this->getTitleAttribute());
        $description = $this->descriptionAttribute === null ? null : $record->getAttribute($this->descriptionAttribute);
        if (! is_string($title) || ($description !== null && ! is_string($description))) {
            throw new InvalidArgumentException(self::RELATION_NAME.' title must be text and description text or null.');
        }
        $item = ['id' => (string) $record->getAttribute($ownerKey), 'label' => $title];
        if ($description !== null) {
            $item['auxiliaryData'] = ['description' => $description];
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function relationOptionProps(FormContext $context): array
    {
        assert($context->record !== null && $context->panel !== null && $context->resource !== null);
        $parameters = ['field' => $this->name, 'operation' => $context->operation];
        if ($context->operation === 'edit') {
            $parameters[$context->relation === null ? 'record' : 'related_record'] = $context->record->getRouteKey();
        }

        return [
            'optionsUrl' => $context->relation?->url('fields.options', extra: $parameters)
                ?? route($context->resource->routeName($context->panel->key(), 'fields.options'), $parameters, false),
            'placeholder' => $this->placeholder ?? __('laraloop::messages.search_placeholder'),
            'minQueryLength' => $this->minQueryLength,
            'debounceMs' => $this->debounceMs,
            'maxMenuItems' => $this->optionsLimit,
            'hasEntriesOnFocus' => $this->hasEntriesOnFocus,
        ];
    }
}
