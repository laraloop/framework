<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Closure;
use Illuminate\Support\Number;
use InvalidArgumentException;
use Laraloop\Support\NumberValue;

class Partition extends Widget
{
    use HasAggregateSource;

    private ?string $groupColumn = null;

    /** @var array<string|int, string> */
    private array $labels = [];

    /** @var array<string|int, string> */
    private array $colors = [];

    private string $appearance = 'bar';

    private string $legendValues = 'percentage';

    public function type(): string
    {
        return 'partition';
    }

    public function props(): array
    {
        return ['appearance' => $this->appearance, 'legendValues' => $this->legendValues];
    }

    public function groupBy(string $column): static
    {
        $this->groupColumn = $column;

        return $this;
    }

    /** @param array<string|int, string> $labels */
    public function labels(array $labels): static
    {
        $this->labels = $labels;

        return $this;
    }

    /** @param array<string|int, string> $colors */
    public function colors(array $colors): static
    {
        foreach ($colors as $color) {
            WidgetGroups::color($color, null);
        }
        $this->colors = $colors;

        return $this;
    }

    public function appearance(string $appearance): static
    {
        if (! in_array($appearance, ['bar', 'donut'], true)) {
            throw new InvalidArgumentException('Unsupported Partition appearance.');
        }
        $this->appearance = $appearance;

        return $this;
    }

    public function legendValues(string $mode): static
    {
        if (! in_array($mode, ['value', 'percentage', 'both'], true)) {
            throw new InvalidArgumentException('Unsupported Partition legend mode.');
        }
        $this->legendValues = $mode;

        return $this;
    }

    public function data(Closure $callback): static
    {
        $this->source = 'data';
        $this->input = $callback;

        return $this;
    }

    protected function resolveData(WidgetContext $context): array
    {
        if ($this->source !== 'data' && ($this->groupColumn === null || $this->groupColumn === '')) {
            throw new InvalidArgumentException('Partition aggregate requires groupBy.');
        }
        $input = $this->input($context);
        if ($this->source === 'data') {
            if (! $input instanceof PartitionResult) {
                throw new InvalidArgumentException('Partition data must return PartitionResult.');
            }
            $items = $input->groups;
        } else {
            $items = (new WidgetAggregate($input, $this->source, $this->column, $this->dateColumn))->groups((string) $this->groupColumn, $context->period);
        }
        $groups = [];
        $seen = [];
        $total = 0;
        foreach ($items as $item) {
            $key = WidgetGroups::normalize($item['key']);
            $id = WidgetGroups::identity($key);
            if (isset($seen[$id])) {
                throw new InvalidArgumentException('Duplicate Partition group.');
            }
            $seen[$id] = true;
            $value = NumberValue::prepare($item['value']);
            if ($value !== null && $value < 0) {
                throw new InvalidArgumentException('Partition quantities must be non-negative.');
            }
            $total += $value ?? 0;
            $groups[] = ['key' => $id,
                'label' => ($key === null ? null : ($this->labels[$key] ?? null)) ?? $item['label'] ?? WidgetGroups::label($key),
                'color' => WidgetGroups::color(($key === null ? null : ($this->colors[$key] ?? null)) ?? $item['color'] ?? null, $key),
                'value' => $value, 'text' => $this->text($value, $context)];
        }
        NumberValue::prepare($total);
        foreach ($groups as &$group) {
            $percent = $total > 0 && $group['value'] !== null ? $group['value'] / $total * 100 : null;
            $group['percentage'] = $percent;
            $group['percentageText'] = $percent === null ? null : Number::format($percent, maxPrecision: 1, locale: app()->getLocale()).'%';
        }
        unset($group);

        return ['total' => $total, 'groups' => $groups];
    }
}
