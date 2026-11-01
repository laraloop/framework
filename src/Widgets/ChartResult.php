<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

final readonly class ChartResult
{
    /**
     * @param  list<array{key:string, label:string}>  $categories
     * @param  list<array{key:string, label:string, color?:string, previousPeriod?:bool, periodLabel?:string|null, points:list<array{key:string, value:int|float|string|null, text?:string|null, label?:string|null}>}>  $series
     */
    private function __construct(public array $categories, public array $series) {}

    /**
     * @param  list<array{key:string, label:string}>  $categories
     * @param  list<array{key:string, label:string, color?:string, previousPeriod?:bool, periodLabel?:string|null, points:list<array{key:string, value:int|float|string|null, text?:string|null, label?:string|null}>}>  $series
     */
    public static function make(array $categories, array $series): self
    {
        return new self($categories, $series);
    }
}
