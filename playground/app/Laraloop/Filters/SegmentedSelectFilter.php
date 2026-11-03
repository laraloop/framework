<?php

declare(strict_types=1);

namespace App\Laraloop\Filters;

use Laraloop\Tables\Filters\SelectFilter;

final class SegmentedSelectFilter extends SelectFilter
{
    protected function valueDefinition(string $operator): array
    {
        $definition = parent::valueDefinition($operator);

        return $definition['type'] === 'enum' ? [
            'type' => 'custom', 'renderer' => 'app:segmented-select',
            'props' => ['label' => $this->getLabel(), 'options' => $definition['values'], 'clearLabel' => __('demo.clear_filter', ['label' => $this->getLabel()])],
        ] : $definition;
    }
}
