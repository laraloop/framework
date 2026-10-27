<?php

declare(strict_types=1);

namespace Laraloop\Details\Data;

final class DetailData
{
    /** @param list<array<string, mixed>> $schema */
    public function __construct(public array $schema) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['schema' => $this->schema];
    }
}
