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
        $reserved = [
            '_search',
            ...($panel->hasDatabaseNotifications() ? ['notifications'] : []),
            ...($panel->hasLogin() ? ['login', 'logout'] : []),
            ...($panel->hasPasswordReset() ? ['forgot-password', 'reset-password'] : []),
        ];
        if ($panel->dashboard() !== null) {
            $reserved[] = 'dashboard';
        }
        foreach ($panel->resources() as $resource) {
            if ($panel->account() !== null && $resource->slug() === 'account') {
                throw new InvalidArgumentException('Reserved Account path: account');
            }
            if (in_array($resource->slug(), $reserved, true)) {
                throw new InvalidArgumentException("Reserved authentication path: {$resource->slug()}");
            }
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

    /** @param class-string<Panel> $class */
    public function resolvePanel(string $class): Panel
    {
        $matches = array_values(array_filter($this->panels, fn (Panel $panel) => $panel::class === $class));
        if (count($matches) !== 1) {
            throw new InvalidArgumentException('Missing or ambiguous Panel registration: '.$class);
        }

        return $matches[0];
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

    /** @param class-string<\Laraloop\Resources\Resource> $class */
    public function resolveResource(string $panel, string $class, ?string $registration = null): ResourceConfiguration
    {
        $matches = array_values(array_filter($this->resources($panel), fn (ResourceConfiguration $config) => $class === $config->resource::class && ($registration === null || $config->name === $registration)));
        if (count($matches) !== 1) {
            throw new InvalidArgumentException('Missing or ambiguous Resource registration: '.$class.' ('.($registration ?? 'unspecified').') in '.$panel);
        }

        return $matches[0];
    }

    public function resource(string $panel, string $key): ResourceConfiguration
    {
        return $this->resources[$panel][$key] ?? throw new InvalidArgumentException("Unknown resource: {$key}");
    }
}
