<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Illuminate\Support\Str;
use InvalidArgumentException;

class ChartSeries
{
    use HasAggregateSource;

    private ?string $label = null;

    private ?string $color = null;

    private bool $previous = false;

    final public function __construct(public readonly string $name)
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $name)) {
            throw new InvalidArgumentException('Invalid ChartSeries name.');
        }
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function color(string $color): static
    {
        $this->color = WidgetGroups::color($color, $this->name);

        return $this;
    }

    public function previousPeriod(): static
    {
        $this->previous = true;

        return $this;
    }

    /** @internal Validate every series before reading any of them. */
    public function validate(WidgetContext $context, ?string $group): void
    {
        if ($this->source === '') {
            throw new InvalidArgumentException('ChartSeries requires an aggregate.');
        }
        if (($group === null || $this->previous) && $context->period === null) {
            throw new InvalidArgumentException('Daily and previous series require periods.');
        }
    }

    /** @internal
     * @return array{key:string, label:string, color:string, previousPeriod:bool, periodLabel:?string, points:list<array{key:?string, value:int|float|null, text:?string, label:?string}>} */
    public function resolve(WidgetContext $context, ?string $group): array
    {
        $this->validate($context, $group);
        $aggregate = new WidgetAggregate($this->input($context), $this->source, $this->column, $this->dateColumn);
        $points = [];
        if ($group !== null) {
            foreach ($aggregate->groups($group, $context->period, $this->previous) as $item) {
                $points[] = [...$item, 'text' => $this->text($item['value'], $context), 'label' => null];
            }
        } else {
            $period = $context->period;
            if ($period === null) {
                throw new InvalidArgumentException('Daily series require periods.');
            }
            $values = $aggregate->series($period, $this->previous);
            $actualStart = $this->previous ? $period->previousStart : $period->start;
            foreach ($values as $i => $value) {
                $date = $actualStart->addDays($i);
                $date->locale(app()->getLocale());
                $points[] = ['key' => $period->start->addDays($i)->toDateString(), 'value' => $value,
                    'text' => $this->text($value, $context), 'label' => $date->isoFormat('ll')];
            }
        }

        $periodLabel = $context->period === null ? null : ($this->previous
            ? __('laraloop::messages.widget_previous', ['days' => $context->period->days])
            : __('laraloop::messages.widget_period', ['days' => $context->period->days]));
        if ($periodLabel !== null && ! is_string($periodLabel)) {
            throw new InvalidArgumentException('Widget period translations must be strings.');
        }

        return ['key' => $this->name, 'label' => $this->label ?? Str::headline($this->name),
            'color' => WidgetGroups::color($this->color, $this->name), 'previousPeriod' => $this->previous,
            'periodLabel' => $periodLabel,
            'points' => $points];
    }

    /** @internal */
    public function missingValue(): ?int
    {
        return in_array($this->source, ['count', 'sum'], true) ? 0 : null;
    }

    /** @internal */
    public function format(int|float|null $value, WidgetContext $context): ?string
    {
        return $this->text($value, $context);
    }
}
