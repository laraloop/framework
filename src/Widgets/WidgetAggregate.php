<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Grammar;
use Illuminate\Database\Query\Builder as Query;
use InvalidArgumentException;
use Laraloop\Support\NumberValue;

/** @internal A resolved, scoped source; every read uses its own copy. */
final class WidgetAggregate
{
    private Query $query;

    private string $driver;

    private string $column;

    private string $dateColumn;

    public function __construct(mixed $source, private readonly string $operation, string $column, string $dateColumn)
    {
        if (! $source instanceof Builder) {
            throw new InvalidArgumentException('Widget aggregate requires an Eloquent builder.');
        }
        if (! in_array($operation, ['count', 'sum', 'avg', 'min', 'max'], true)) {
            throw new InvalidArgumentException('Unsupported Widget aggregate.');
        }
        $this->driver = $source->getModel()->getConnection()->getDriverName();
        $this->query = (clone $source)->toBase();
        foreach (['groups', 'havings', 'unions', 'distinct', 'limit', 'offset', 'unionLimit', 'unionOffset'] as $clause) {
            if ($this->query->{$clause} !== null && $this->query->{$clause} !== false && $this->query->{$clause} !== []) {
                throw new InvalidArgumentException('Widget aggregates require an ungrouped, unlimited source; use data() for complex queries.');
            }
        }
        $this->column = $column === '*' ? '*' : $source->getModel()->qualifyColumn($column);
        $this->dateColumn = $source->getModel()->qualifyColumn($dateColumn);
    }

    private function window(?WidgetPeriod $period, bool $previous = false): Query
    {
        $query = clone $this->query;
        $period?->constrain($query, $this->dateColumn, $previous);

        return $query;
    }

    public function value(?WidgetPeriod $period, bool $previous = false): int|float|null
    {
        return NumberValue::prepare($this->window($period, $previous)->{$this->operation}($this->column));
    }

    /** @return list<int|float|null> */
    public function series(WidgetPeriod $period, bool $previous = false): array
    {
        $query = $this->window($period, $previous)->reorder();
        $day = $this->expression('day', $this->dateColumn);
        $rows = $query->select([])
            ->selectExpression($day, 'widget_day')
            ->selectExpression($this->expression($this->operation, $this->column), 'widget_value')
            ->groupBy($day)->get()->keyBy('widget_day');
        $values = [];
        $start = $previous ? $period->previousStart : $period->start;
        for ($i = 0; $i < $period->days; $i++) {
            $date = $start->addDays($i);
            $row = $rows->get($date->toDateString());
            $values[] = NumberValue::prepare($row->widget_value ?? (in_array($this->operation, ['count', 'sum'], true) ? 0 : null));
        }

        return $values;
    }

    /** @return list<array{key: string|null, value: int|float|null}> */
    public function groups(string $column, ?WidgetPeriod $period, bool $previous = false): array
    {
        $query = $this->window($period, $previous)->reorder();
        $rows = $query->select($column.' as widget_group')
            ->selectExpression($this->expression($this->operation, $this->column), 'widget_value')
            ->groupBy($column)->get();
        $groups = [];
        foreach ($rows as $row) {
            $groups[] = ['key' => WidgetGroups::normalize($row->widget_group), 'value' => NumberValue::prepare($row->widget_value ?? (in_array($this->operation, ['count', 'sum'], true) ? 0 : null))];
        }
        usort($groups, fn (array $a, array $b) => WidgetGroups::compare($a['key'], $b['key']));

        return $groups;
    }

    // Laravel's expression contract keeps identifiers quoted by the active grammar.
    // No raw SQL or operator is accepted from the request.
    private function expression(string $operation, string $column): Expression
    {
        return new class($operation, $column, $this->driver) implements Expression
        {
            public function __construct(private readonly string $operation, private readonly string $column, private readonly string $driver) {}

            public function getValue(Grammar $grammar): string
            {
                $column = $grammar->wrap($this->column);
                if ($this->operation === 'day') {
                    return match ($this->driver) {
                        'sqlite', 'mysql', 'mariadb', 'pgsql' => 'DATE('.$column.')',
                        'sqlsrv' => 'CAST('.$column.' AS date)',
                        default => throw new InvalidArgumentException('Use data() for daily series on this database driver.'),
                    };
                }

                return match ($this->operation) {
                    'count' => 'COUNT('.$column.')',
                    'sum' => 'SUM('.$column.')',
                    'avg' => 'AVG('.$column.')',
                    'min' => 'MIN('.$column.')',
                    'max' => 'MAX('.$column.')',
                    default => throw new InvalidArgumentException('Unsupported Widget aggregate.'),
                };
            }
        };
    }
}
