<?php

declare(strict_types=1);

namespace Laraloop\Forms\Data;

final class FormData
{
    /** @param list<array<string, mixed>> $schema
     * @param array<string, mixed> $values */
    public function __construct(public array $schema, public array $values, public ?int $maxWidth = 720) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['maxWidth' => $this->maxWidth, 'schema' => $this->schema, 'values' => (object) $this->values];
    }
}
