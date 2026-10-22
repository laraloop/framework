<?php

declare(strict_types=1);

namespace Laraloop\Forms\Data;

final class FormData
{
    /** @param list<FieldData> $fields
     * @param array<string, mixed> $values */
    public function __construct(public array $fields, public array $values) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['fields' => array_map(fn (FieldData $field) => $field->toArray(), $this->fields), 'values' => (object) $this->values];
    }
}
