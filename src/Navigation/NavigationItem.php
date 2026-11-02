<?php

declare(strict_types=1);

namespace Laraloop\Navigation;

use InvalidArgumentException;

final class NavigationItem
{
    private ?string $label = null;

    private ?string $icon = null;

    private ?string $url = null;

    /** @param class-string<\Laraloop\Resources\Resource>|null $resourceClass */
    private function __construct(public readonly ?string $key, public readonly ?string $resourceClass = null, public readonly ?string $registration = null) {}

    public static function make(string $key): self
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Navigation link key must not be empty.');
        }

        return new self($key);
    }

    /** @param class-string<\Laraloop\Resources\Resource> $class */
    public static function resource(string $class, ?string $registration = null): self
    {
        return new self(null, $class, $registration);
    }

    public function label(string $label): self
    {
        if (trim($label) === '') {
            throw new InvalidArgumentException('Navigation label must not be empty.');
        }
        $this->label = $label;

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function url(string $url): self
    {
        if ($this->resourceClass !== null || trim($url) === '') {
            throw new InvalidArgumentException('Only a custom navigation link accepts a non-empty URL.');
        }
        $this->url = $url;

        return $this;
    }

    public function getLabel(?string $fallback = null): string
    {
        return $this->label ?? $fallback ?? $this->key ?? '';
    }

    public function getIcon(?string $fallback = null): ?string
    {
        return $this->icon ?? $fallback;
    }

    public function getUrl(): string
    {
        return $this->url ?? throw new InvalidArgumentException("Navigation link {$this->key} requires a URL.");
    }
}
