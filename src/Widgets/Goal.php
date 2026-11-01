<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Closure;
use Illuminate\Support\Number;
use InvalidArgumentException;
use Laraloop\Support\NumberValue;

class Goal extends NumericWidget
{
    private bool $hasTarget = false;

    private int|float|string|null|Closure $target = null;

    public function type(): string
    {
        return 'goal';
    }

    public function target(int|float|string|null|Closure $target): static
    {
        $this->hasTarget = true;
        $this->target = $target;

        return $this;
    }

    protected function resolveData(WidgetContext $context): array
    {
        if (($this->source === 'data') === $this->hasTarget) {
            throw new InvalidArgumentException('Goal requires target() with value/aggregate, or a complete data() result without target().');
        }
        $input = $this->input($context);
        if ($this->source === 'data') {
            if (! $input instanceof GoalResult) {
                throw new InvalidArgumentException('Goal data must return GoalResult.');
            }
            $result = $input;
        } else {
            $value = $this->source === 'value' ? NumberValue::prepare($input) : (new WidgetAggregate($input, $this->source, $this->column, $this->dateColumn))->value($context->period);
            $target = $this->target instanceof Closure ? ($this->target)($context) : $this->target;
            $result = GoalResult::make($value, NumberValue::prepare($target));
        }
        $percent = $result->value === null || $result->target === null || $result->value < 0 || $result->target <= 0 ? null : NumberValue::prepare($result->value / $result->target * 100);

        return ['value' => $result->value, 'text' => $this->text($result->value, $context), 'target' => $result->target, 'targetText' => $this->text($result->target, $context),
            'percentage' => $percent, 'percentageText' => $percent === null ? null : Number::format(round($percent), precision: 0, locale: app()->getLocale()).'%'];
    }
}
