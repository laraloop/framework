<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Illuminate\Support\Number;
use InvalidArgumentException;
use Laraloop\Support\NumberValue;

class Counter extends NumericWidget
{
    private string $appearance = 'standard';

    private bool $comparison = false;

    private ?bool $higherIsBetter = null;

    private bool $sparkline = false;

    public function type(): string
    {
        return 'counter';
    }

    public function props(): array
    {
        return ['appearance' => $this->appearance];
    }

    public function appearance(string $appearance = 'standard'): static
    {
        if (! in_array($appearance, ['standard', 'compact', 'value-first'], true)) {
            throw new InvalidArgumentException('Unsupported Counter appearance.');
        }
        $this->appearance = $appearance;

        return $this;
    }

    public function compare(?bool $higherIsBetter = null): static
    {
        $this->comparison = true;
        $this->higherIsBetter = $higherIsBetter;

        return $this;
    }

    public function sparkline(): static
    {
        $this->sparkline = true;

        return $this;
    }

    protected function resolveData(WidgetContext $context): array
    {
        if (($this->comparison || $this->sparkline) && (in_array($this->source, ['value', 'data'], true) || $context->period === null)) {
            throw new InvalidArgumentException('Automatic comparison and sparkline require an aggregate and periods.');
        }
        $input = $this->input($context);
        if ($this->source === 'data') {
            if (! $input instanceof CounterResult) {
                throw new InvalidArgumentException('Counter data must return CounterResult.');
            }
            $result = $input;
        } elseif ($this->source === 'value') {
            $result = CounterResult::make(NumberValue::prepare($input));
        } else {
            $aggregate = new WidgetAggregate($input, $this->source, $this->column, $this->dateColumn);
            $result = CounterResult::make($aggregate->value($context->period));
            if ($this->comparison) {
                $result->compareTo($aggregate->value($context->period, true), $this->higherIsBetter);
            }
            if ($this->sparkline && $context->period !== null) {
                $result->sparkline($aggregate->series($context->period));
            }
        }
        $comparison = null;
        if ($result->hasComparison) {
            $delta = $result->value === null || $result->previous === null ? null : NumberValue::prepare($result->value - $result->previous);
            $percent = $delta === null || $result->previous == 0 ? null : NumberValue::prepare($delta / abs($result->previous) * 100);
            $rounded = $percent === null ? null : round($percent, 1);
            $comparison = [
                'percent' => $percent, 'text' => $rounded === null ? null : (($rounded > 0 ? '+' : '').Number::format($rounded == 0 ? 0 : $rounded, maxPrecision: 1, locale: app()->getLocale()).'%'),
                'direction' => $delta === null ? null : ($delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat')),
                'sentiment' => $delta === null || $delta == 0 || $result->higherIsBetter === null ? 'neutral' : (($delta > 0) === $result->higherIsBetter ? 'favorable' : 'unfavorable'),
                'label' => $context->period === null ? __('laraloop::messages.widget_comparison') : __('laraloop::messages.widget_previous', ['days' => $context->period->days]),
            ];
        }

        return ['value' => $result->value, 'text' => $this->text($result->value, $context), 'comparison' => $comparison,
            'sparkline' => $result->series === null ? null : ['values' => $result->series, 'label' => $context->period === null ? __('laraloop::messages.widget_trend') : __('laraloop::messages.widget_period_trend', ['days' => $context->period->days])]];
    }
}
