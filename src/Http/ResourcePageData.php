<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Laraloop\Auth\AuthUrls;
use Laraloop\Localization\UiCatalog;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;

/** @internal Request-scoped presentation shared by Resource pages. */
final class ResourcePageData
{
    public function __construct(
        private readonly PanelRegistry $panels,
        private readonly UiCatalog $catalog,
        private readonly ResourceAccess $access,
        private readonly ResourceContext $context,
        private readonly AuthUrls $authUrls,
    ) {}

    /** @return array<string, mixed> */
    public function forResource(Panel $panel, ResourceConfiguration $config): array
    {
        $navigation = [];
        foreach ($this->panels->resources($panel->key()) as $item) {
            if ($this->access->allows('viewAny', $item->resource->model())) {
                $navigation[] = [
                    'key' => $item->key(),
                    'label' => $item->resource->label(),
                    'icon' => $item->resource->icon(),
                    'url' => $this->context->url($panel, $item, 'index'),
                ];
            }
        }

        $logout = $this->authUrls->logout($panel);

        return [
            'panel' => ['key' => $panel->key(), 'label' => $panel->label(), 'navigation' => $navigation, 'logout' => $logout === null ? null : ['url' => $logout, 'csrfToken' => csrf_token()]],
            'resource' => ['key' => $config->key(), 'label' => $config->resource->label()],
            'localization' => $this->catalog->data(),
        ];
    }
}
