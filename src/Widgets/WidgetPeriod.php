<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as Query;

final readonly class WidgetPeriod
{
    public CarbonImmutable $start;

    public CarbonImmutable $end;

    public CarbonImmutable $previousStart;

    public CarbonImmutable $previousEnd;

    public string $timezone;

    public function __construct(public int $days, CarbonImmutable $now)
    {
        $this->start = $now->startOfDay()->subDays($days - 1);
        $this->end = $now;
        $this->previousStart = $this->start->subDays($days);
        $this->previousEnd = $this->start;
        $this->timezone = $now->timezoneName;
    }

    /** @internal
     * @param Builder<Model>|Query $query */
    public function constrain(Builder|Query $query, string $column, bool $previous = false): void
    {
        $start = $previous ? $this->previousStart : $this->start;
        $end = $previous ? $this->previousEnd : $this->end;
        $bound = $end->format('H:i:s.u') === '00:00:00.000000'
            ? $end->toDateString()
            : ($end->micro === 0 ? $end->toDateTimeString() : $end->format('Y-m-d H:i:s.u'));
        $query->where($column, '>=', $start->toDateString())->where($column, '<', $bound);
    }
}
