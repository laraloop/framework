<?php

declare(strict_types=1);

namespace Laraloop\Navigation;

use InvalidArgumentException;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

/** @internal Composes request-local navigation from existing registrations. */
final class PanelNavigation
{
    public function __construct(private readonly PanelRegistry $panels, private readonly ResourceAccess $access, private readonly ResourceContext $context) {}

    /** @return array{nodes: list<array<string, mixed>>, searchable: bool} */
    public function forPanel(Panel $panel, string $resourcesLabel): array
    {
        $visible = [];
        $searchable = false;
        foreach ($this->panels->resources($panel->key()) as $config) {
            if ($this->access->allows('viewAny', $config->resource->model())) {
                $searchable = $searchable || $config->resource->globalSearch() !== null;
                $visible[$config->key()] = ['kind' => 'page', 'key' => $config->key(), 'label' => $config->resource->label(), 'icon' => $config->resource->icon(), 'url' => $this->context->url($panel, $config, 'index')];
            }
        }
        $nodes = [];
        if (($dashboard = $panel->dashboard()) !== null) {
            $nodes[] = ['kind' => 'page', 'key' => 'laraloop:page:dashboard', 'label' => $dashboard->getLabel(), 'icon' => 'laraloop:dashboard', 'url' => route('laraloop.'.$panel->key().'.dashboard.show', absolute: false)];
        }
        $assigned = $links = $sections = [];
        $declarations = $panel->navigation();
        foreach ($declarations as $node) {
            if ($node instanceof NavigationItem) {
                $item = $this->item($panel, $node, $visible, $assigned, $links);
                if ($item !== null) {
                    $nodes[] = $item;
                }
            } elseif ($node instanceof NavigationSection) {
                if (isset($sections[$node->key])) {
                    throw new InvalidArgumentException('Duplicate navigation section: '.$node->key);
                }
                $sections[$node->key] = true;
                $items = [];
                foreach ($node->getItems() as $child) {
                    $item = $this->item($panel, $child, $visible, $assigned, $links);
                    if ($item !== null) {
                        $items[] = $item;
                    }
                }
                if ($items !== []) {
                    $nodes[] = ['kind' => 'section', 'key' => 'laraloop:navigation:section:'.$node->key, 'label' => $node->getLabel(), 'items' => $items];
                }
            } else {
                throw new InvalidArgumentException('Panel navigation accepts only NavigationItem or NavigationSection.');
            }
        }
        $remaining = array_values(array_diff_key($visible, $assigned));
        if ($remaining !== []) {
            $nodes[] = ['kind' => 'section', 'key' => 'laraloop:navigation:resources', 'label' => $resourcesLabel, 'items' => $remaining];
        }

        return ['nodes' => $nodes, 'searchable' => $searchable];
    }

    /**
     * @param  array<string, array<string, mixed>>  $visible
     * @param  array<string, true>  $assigned
     * @param  array<string, true>  $links
     * @return array<string, mixed>|null
     */
    private function item(Panel $panel, NavigationItem $item, array $visible, array &$assigned, array &$links): ?array
    {
        if ($item->resourceClass !== null) {
            $config = $this->panels->resolveResource($panel->key(), $item->resourceClass, $item->registration);
            if (isset($assigned[$config->key()])) {
                throw new InvalidArgumentException('Duplicate navigation Resource: '.$config->key());
            }
            $assigned[$config->key()] = true;
            $page = $visible[$config->key()] ?? null;
            if ($page === null) {
                return null;
            }

            return [...$page, 'label' => $item->getLabel($page['label']), 'icon' => $item->getIcon($page['icon'])];
        }
        if (isset($links[$item->key])) {
            throw new InvalidArgumentException('Duplicate navigation link: '.$item->key);
        }
        $links[$item->key] = true;

        return ['kind' => 'link', 'key' => 'laraloop:navigation:link:'.$item->key, 'label' => $item->getLabel(), 'icon' => $item->getIcon(), 'url' => $item->getUrl()];
    }
}
