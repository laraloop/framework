<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Closure;

abstract class NumericWidget extends Widget
{
    use HasAggregateSource;

    public function value(int|float|string|null|Closure $value): static
    {
        $this->source = 'value';
        $this->input = $value;

        return $this;
    }

    public function data(Closure $callback): static
    {
        $this->source = 'data';
        $this->input = $callback;

        return $this;
    }
}
