<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Support\NumberValue;

abstract class NumericWidget extends Widget
{
    protected string $source = '';

    protected mixed $input = null;

    protected string $column = '*';

    protected string $dateColumn = 'created_at';

    private ?Closure $formatter = null;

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

    public function formatUsing(Closure $callback): static
    {
        $this->formatter = $callback;

        return $this;
    }

    /** @param Builder<Model>|Closure $query */
    public function count(Builder|Closure $query, string $column = '*', string $dateColumn = 'created_at'): static
    {
        return $this->aggregate('count', $query, $column, $dateColumn);
    }

    /** @param Builder<Model>|Closure $query */
    public function sum(Builder|Closure $query, string $column, string $dateColumn = 'created_at'): static
    {
        return $this->aggregate('sum', $query, $column, $dateColumn);
    }

    /** @param Builder<Model>|Closure $query */
    public function avg(Builder|Closure $query, string $column, string $dateColumn = 'created_at'): static
    {
        return $this->aggregate('avg', $query, $column, $dateColumn);
    }

    /** @param Builder<Model>|Closure $query */
    public function min(Builder|Closure $query, string $column, string $dateColumn = 'created_at'): static
    {
        return $this->aggregate('min', $query, $column, $dateColumn);
    }

    /** @param Builder<Model>|Closure $query */
    public function max(Builder|Closure $query, string $column, string $dateColumn = 'created_at'): static
    {
        return $this->aggregate('max', $query, $column, $dateColumn);
    }

    /** @param Builder<Model>|Closure $query */
    private function aggregate(string $operation, Builder|Closure $query, string $column, string $dateColumn): static
    {
        $this->source = $operation;
        $this->input = $query;
        $this->column = $column;
        $this->dateColumn = $dateColumn;

        return $this;
    }

    protected function input(WidgetContext $context): mixed
    {
        if ($this->source === '') {
            throw new InvalidArgumentException('Widget requires a numeric source.');
        }

        return $this->input instanceof Closure ? ($this->input)($context) : $this->input;
    }

    protected function text(int|float|null $value, WidgetContext $context): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($this->formatter === null) {
            return NumberValue::text($value);
        }
        $text = ($this->formatter)($value, $context);
        if (! is_string($text)) {
            throw new InvalidArgumentException('Widget formatter must return a string.');
        }

        return $text;
    }
}
