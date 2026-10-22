<?php

declare(strict_types=1);

namespace Laraloop\Forms;

use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Laraloop\Forms\Data\FormData;
use Laraloop\Forms\Fields\Field;

final class Form
{
    /** @var list<Field> */
    private array $fields = [];

    public static function make(): self
    {
        return new self;
    }

    /** @param list<Field> $fields */
    public function fields(array $fields): self
    {
        $names = array_map(fn (Field $field) => $field->name, $fields);
        if (count($names) !== count(array_unique($names))) {
            throw new InvalidArgumentException('Duplicate field name.');
        }
        $this->fields = $fields;

        return $this;
    }

    /** @return list<Field> */
    private function participating(FormContext $context): array
    {
        return array_values(array_filter($this->fields, fn (Field $field) => $field->participates($context)));
    }

    public function toData(FormContext $context): FormData
    {
        $fields = [];
        $values = [];
        foreach ($this->participating($context) as $field) {
            $fields[] = $field->toData();
            $values[$field->name] = $field->resolve($context->record);
        }

        return new FormData($fields, $values);
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function validate(FormContext $context, array $input): array
    {
        $rules = [];
        $labels = [];
        foreach ($this->participating($context) as $field) {
            $rules[$field->name] = $field->validationRules();
            $labels[$field->name] = $field->toData()->label;
        }

        return Validator::make($input, $rules, [], $labels)->validate();
    }

    /** @param array<string, mixed> $validated */
    public function fill(FormContext $context, array $validated): void
    {
        foreach ($this->participating($context) as $field) {
            if (array_key_exists($field->name, $validated)) {
                $field->fill($context->record, $validated[$field->name]);
            }
        }
    }
}
