<?php

declare(strict_types=1);

namespace Laraloop\Forms;

use Laraloop\Forms\Contracts\PersistsRelationship;
use Laraloop\Forms\Fields\Field;

/** @internal Request-local presence tracking; omitted values validate but never sync. */
final class ResourceRelationships
{
    /** @var list<Field&PersistsRelationship> */
    private array $fields;

    /** @var array<string, true> */
    private array $present = [];

    public function __construct(Form $form, private readonly FormContext $context)
    {
        $this->fields = array_values(array_filter($form->fields($context), fn (Field $field) => $field instanceof PersistsRelationship));
    }

    public function participates(): bool
    {
        return $this->fields !== [];
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function normalize(array $input): array
    {
        assert($this->context->record !== null);
        foreach ($this->fields as $field) {
            if (array_key_exists($field->name, $input)) {
                $this->present[$field->name] = true;
            } else {
                $input[$field->name] = $field->resolve($this->context->record);
            }
        }

        return $input;
    }

    /** @param array<string, mixed> $validated */
    public function persist(array $validated): void
    {
        foreach ($this->fields as $field) {
            if (isset($this->present[$field->name]) && array_key_exists($field->name, $validated)) {
                $field->persistRelationship($this->context, $validated[$field->name]);
            }
        }
    }
}
