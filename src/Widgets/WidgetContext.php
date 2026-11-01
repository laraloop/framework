<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;

final readonly class WidgetContext
{
    public function __construct(public Request $request, public Panel $panel, public CarbonImmutable $now, public ?WidgetPeriod $period = null) {}
}
