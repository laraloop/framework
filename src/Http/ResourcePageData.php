<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Laraloop\Panels\Panel;
use Laraloop\Resources\ResourceConfiguration;

/** @internal Request-scoped presentation shared by Resource pages. */
final class ResourcePageData
{
    public function __construct(private readonly PanelPageData $pages) {}

    /** @return array<string, mixed> */
    public function forResource(Panel $panel, ResourceConfiguration $config): array
    {
        return [
            ...$this->pages->forPanel($panel, $config->key()),
            'resource' => ['key' => $config->key(), 'label' => $config->resource->label()],
        ];
    }
}
