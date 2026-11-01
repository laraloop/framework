<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Laraloop\Support\NumberValue;

final class CounterResult
{
    public readonly int|float|null $value;

    public bool $hasComparison = false;

    public int|float|null $previous = null;

    public ?bool $higherIsBetter = null;

    /** @var list<int|float|null>|null */
    public ?array $series = null;

    private function __construct(int|float|string|null $value)
    {
        $this->value = NumberValue::prepare($value);
    }

    public static function make(int|float|string|null $value): self
    {
        return new self($value);
    }

    public function compareTo(int|float|string|null $previous, ?bool $higherIsBetter = null): self
    {
        $this->hasComparison = true;
        $this->previous = NumberValue::prepare($previous);
        $this->higherIsBetter = $higherIsBetter;

        return $this;
    }

    /** @param list<int|float|string|null> $values */
    public function sparkline(array $values): self
    {
        $this->series = array_map(NumberValue::prepare(...), $values);

        return $this;
    }
}
