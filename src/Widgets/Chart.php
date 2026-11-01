<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Closure;
use InvalidArgumentException;
use Laraloop\Support\NumberValue;

class Chart extends Widget
{
    private string $appearance = 'line';

    private ?string $groupColumn = null;

    /** @var array<string|int,string> */
    private array $labels = [];

    /** @var list<ChartSeries> */
    private array $series = [];

    private ?Closure $data = null;

    public function type(): string
    {
        return 'chart';
    }

    public function props(): array
    {
        return ['appearance' => $this->appearance];
    }

    public function appearance(string $appearance): static
    {
        if (! in_array($appearance, ['line', 'area', 'bar'], true)) {
            throw new InvalidArgumentException('Unsupported Chart appearance.');
        }
        $this->appearance = $appearance;

        return $this;
    }

    public function groupBy(string $column): static
    {
        if ($column === '') {
            throw new InvalidArgumentException('Chart groupBy requires a column.');
        }
        $this->groupColumn = $column;

        return $this;
    }

    /** @param array<string|int,string> $labels */
    public function labels(array $labels): static
    {
        $this->labels = $labels;

        return $this;
    }

    /** @param array<mixed> $series */
    public function series(array $series): static
    {
        if ($series === [] || ! array_is_list($series)) {
            throw new InvalidArgumentException('Chart requires a non-empty list of series.');
        }
        $keys = [];
        foreach ($series as $item) {
            if (! $item instanceof ChartSeries || isset($keys[$item->name])) {
                throw new InvalidArgumentException('Chart series require unique names.');
            }
            $keys[$item->name] = true;
        }
        $this->series = $series;
        $this->data = null;

        return $this;
    }

    public function data(Closure $callback): static
    {
        $this->data = $callback;
        $this->series = [];

        return $this;
    }

    protected function resolveData(WidgetContext $context): array
    {
        $custom = $this->data !== null;
        $result = $custom ? ($this->data)($context) : $this->automatic($context);
        if (! $result instanceof ChartResult) {
            throw new InvalidArgumentException('Chart data must return ChartResult.');
        }
        if ($result->series === []) {
            throw new InvalidArgumentException('ChartResult requires at least one series.');
        }
        $categories = [];
        $known = [];
        foreach ($result->categories as $category) {
            if (isset($known['c:'.$category['key']])) {
                throw new InvalidArgumentException('Chart categories require unique string keys.');
            }
            $known['c:'.$category['key']] = true;
            $categories[] = ['key' => $category['key'], 'label' => ($custom ? ($this->labels[$category['key']] ?? null) : null) ?? $category['label']];
        }
        $series = [];
        $seen = [];
        foreach ($result->series as $item) {
            if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $item['key']) || isset($seen[$item['key']])) {
                throw new InvalidArgumentException('Chart series require unique valid names.');
            }
            $seen[$item['key']] = true;
            $points = [];
            foreach ($item['points'] as $point) {
                $id = 'c:'.$point['key'];
                if (! isset($known[$id]) || isset($points[$id])) {
                    throw new InvalidArgumentException('Chart point references an unknown or duplicate category.');
                }
                $value = NumberValue::prepare($point['value']);
                $points[$id] = ['key' => $point['key'], 'value' => $value, 'text' => $value === null ? null : ($point['text'] ?? NumberValue::text($value)), 'label' => $point['label'] ?? null];
            }
            $series[] = ['key' => $item['key'], 'label' => $item['label'], 'color' => WidgetGroups::color($item['color'] ?? null, $item['key']),
                'previousPeriod' => $item['previousPeriod'] ?? false, 'periodLabel' => $item['periodLabel'] ?? null,
                'points' => array_map(fn (array $category) => $points['c:'.$category['key']] ?? ['key' => $category['key'], 'value' => null, 'text' => null, 'label' => null], $categories)];
        }

        return ['categories' => $categories, 'series' => $series];
    }

    private function automatic(WidgetContext $context): ChartResult
    {
        if ($this->series === []) {
            throw new InvalidArgumentException('Chart requires series or data.');
        }
        foreach ($this->series as $series) {
            $series->validate($context, $this->groupColumn);
        }
        $resolved = array_map(fn (ChartSeries $series) => $series->resolve($context, $this->groupColumn), $this->series);
        $keys = [];
        foreach ($resolved as $series) {
            foreach ($series['points'] as $point) {
                $keys[WidgetGroups::identity($point['key'])] = $point['key'];
            }
        }
        $keys = array_values($keys);
        usort($keys, WidgetGroups::compare(...));
        $categories = array_map(function (?string $key) use ($context): array {
            $label = WidgetGroups::label($key);
            if ($this->groupColumn === null && $context->period !== null && $key !== null) {
                $date = $context->period->start->setDateFrom($key);
                $date->locale(app()->getLocale());
                $label = $date->isoFormat('ll');
            }

            return ['key' => WidgetGroups::identity($key), 'label' => ($key === null ? null : ($this->labels[$key] ?? null)) ?? $label];
        }, $keys);
        $series = [];
        foreach ($resolved as $i => $item) {
            $points = [];
            foreach ($item['points'] as $point) {
                $id = WidgetGroups::identity($point['key']);
                $points[$id] = [...$point, 'key' => $id];
            }
            $missing = $this->series[$i]->missingValue();
            $item['points'] = array_map(fn (array $category) => $points[$category['key']] ?? ['key' => $category['key'], 'value' => $missing, 'text' => $this->series[$i]->format($missing, $context), 'label' => null], $categories);
            $series[] = $item;
        }

        return ChartResult::make($categories, $series);
    }
}
