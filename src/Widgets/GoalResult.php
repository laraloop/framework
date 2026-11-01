<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Laraloop\Support\NumberValue;

final readonly class GoalResult
{
    public int|float|null $value;

    public int|float|null $target;

    private function __construct(int|float|string|null $value, int|float|string|null $target)
    {
        $this->value = NumberValue::prepare($value);
        $this->target = NumberValue::prepare($target);
    }

    public static function make(int|float|string|null $value, int|float|string|null $target): self
    {
        return new self($value, $target);
    }
}
