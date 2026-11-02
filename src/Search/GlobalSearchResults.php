<?php

declare(strict_types=1);

namespace Laraloop\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

/** @internal Bounded candidates from the common Resource query, presented only after authorization. */
final class GlobalSearchResults
{
    public const MIN_QUERY_LENGTH = 2;

    public function __construct(private readonly PanelRegistry $panels, private readonly ResourceAccess $access, private readonly ResourceContext $context) {}

    /** @return list<array{id: string, label: string, auxiliaryData: array{group: string, description: ?string, icon: ?string}}> */
    public function forPanel(Panel $panel, Request $request, string $text): array
    {
        $text = trim($text);
        if (mb_strlen($text) < self::MIN_QUERY_LENGTH) {
            return [];
        }
        $registrations = [];
        $labels = [__('laraloop::ui.@laraloop.search.pages')];
        foreach ($this->panels->resources($panel->key()) as $config) {
            if (! $this->access->allows('viewAny', $config->resource->model())) {
                continue;
            }
            $search = $config->resource->globalSearch();
            if ($search !== null) {
                $label = $config->resource->label();
                $registrations[] = [$config, $search, $label];
                $labels[] = $label;
            }
        }
        $counts = array_count_values($labels);
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%';
        $items = [];
        foreach ($registrations as [$config, $search, $label]) {
            $attributes = $search->attributes();
            $query = $config->newQuery($request);
            $query->where(function (Builder $nested) use ($attributes, $pattern): void {
                foreach ($attributes as $attribute) {
                    $nested->orWhere($nested->getModel()->qualifyColumn($attribute), 'like', new Expression("? ESCAPE '!'"))->addBinding($pattern, 'where');
                }
            });
            // Include scope ordering before the final key without applying scopes again in get().
            $query = $query->applyScopes()->withoutGlobalScopes();
            $candidates = $query->orderBy($query->getModel()->getQualifiedKeyName())->limit($search->candidateLimit())->get();
            $group = $counts[$label] > 1 ? $label.' ('.$config->slug().')' : $label;
            foreach ($candidates as $record) {
                if (! $this->access->allows('view', $record)) {
                    continue;
                }
                $items[] = [
                    'id' => $this->context->url($panel, $config, 'show', $record),
                    'label' => $config->resource->recordTitle($record),
                    'auxiliaryData' => ['group' => $group, 'description' => $search->description($record), 'icon' => $config->resource->icon()],
                ];
            }
        }

        return $items;
    }
}
