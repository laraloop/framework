<?php

declare(strict_types=1);

namespace Laraloop\Panels;

use InvalidArgumentException;
use Laraloop\Resources\ResourceConfiguration;

final class PanelRegistry
{
    /** @var array<string, Panel> */
    private array $panels = [];

    /** @var array<string, array<string, ResourceConfiguration>> */
    private array $resources = [];

    public function register(Panel $panel): void
    {
        if (isset($this->panels[$panel->key()])) {
            throw new InvalidArgumentException("Duplicate panel: {$panel->key()}");
        }
        foreach ($this->panels as $existing) {
            if ($existing->path() === $panel->path()) {
                throw new InvalidArgumentException("Duplicate panel path: {$panel->path()}");
            }
        }
        $resources = [];
        $slugs = [];
        foreach ($panel->resources() as $resource) {
            if (isset($resources[$resource->key()]) || in_array($resource->slug(), $slugs, true)) {
                throw new InvalidArgumentException("Duplicate resource registration or path: {$resource->key()}");
            }
            $resources[$resource->key()] = $resource;
            $slugs[] = $resource->slug();
        }
        $this->panels[$panel->key()] = $panel;
        $this->resources[$panel->key()] = $resources;
    }

    /** @return array<string, Panel> */
    public function all(): array
    {
        return $this->panels;
    }

    public function get(string $key): Panel
    {
        return $this->panels[$key] ?? throw new InvalidArgumentException("Unknown panel: {$key}");
    }

    /** @return array<string, ResourceConfiguration> */
    public function resources(string $panel): array
    {
        return $this->resources[$panel] ?? [];
    }

    public function resource(string $panel, string $key): ResourceConfiguration
    {
        return $this->resources[$panel][$key] ?? throw new InvalidArgumentException("Unknown resource: {$key}");
    }
}
