<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Forms\Data\FieldData;
use Laraloop\Forms\FormContext;

abstract class Field
{
    protected ?string $label = null;

    private ?string $operation = null;

    /** @var array{description?: string, labelTooltip?: string} */
    private array $metadata = [];

    /** @var list<mixed> */
    private array $rules = [];

    final public function __construct(public readonly string $name)
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new InvalidArgumentException('Foundation fields require a flat attribute name.');
        }
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function description(string $text): static
    {
        $this->metadata['description'] = $text;

        return $this;
    }

    /** Presented by compatible controls; Checkbox does not support a label tooltip. */
    public function labelTooltip(string $text): static
    {
        $this->metadata['labelTooltip'] = $text;

        return $this;
    }

    /** @param list<mixed> $rules */
    public function rules(array $rules): static
    {
        $this->rules = $rules;

        return $this;
    }

    public function onlyOnCreate(): static
    {
        $this->operation = 'create';

        return $this;
    }

    public function onlyOnEdit(): static
    {
        $this->operation = 'edit';

        return $this;
    }

    public function participates(FormContext $context): bool
    {
        return $this->operation === null || $this->operation === $context->operation;
    }

    abstract public function type(): string;

    /** @return list<mixed> */
    abstract protected function structuralRules(?FormContext $context = null): array;

    /** @return list<mixed> */
    public function validationRules(?FormContext $context = null): array
    {
        return [...$this->rules, ...$this->structuralRules($context)];
    }

    /** @return array<string, mixed> */
    protected function props(?FormContext $context = null): array
    {
        return [];
    }

    public function toData(?FormContext $context = null): FieldData
    {
        return new FieldData($this->name, $this->type(), $this->getLabel(), [...$this->props($context), ...$this->metadata]);
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->name;
    }

    public function resolve(Model $record): mixed
    {
        return $this->prepareValue($record->getAttribute($this->name));
    }

    public function prepareValue(mixed $value): mixed
    {
        return $value;
    }

    public function fill(Model $record, mixed $value): void
    {
        $record->setAttribute($this->name, $value);
    }
}
