<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

final readonly class PartitionResult
{
    /** @param list<array{key: string|int|null, value: int|float|string|null, label?: string, color?: string}> $groups */
    private function __construct(public array $groups) {}

    /** @param list<array{key: string|int|null, value: int|float|string|null, label?: string, color?: string}> $groups */
    public static function make(array $groups): self
    {
        return new self($groups);
    }
}
