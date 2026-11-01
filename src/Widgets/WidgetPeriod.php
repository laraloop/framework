<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Carbon\CarbonImmutable;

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
}
