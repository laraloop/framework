<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Laraloop\Auth\AuthUrls;
use Laraloop\Localization\UiCatalog;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

/** @internal Request-scoped presentation shared by protected Panel pages. */
final class PanelPageData
{
    public function __construct(
        private readonly PanelRegistry $panels,
        private readonly UiCatalog $catalog,
        private readonly ResourceAccess $access,
        private readonly ResourceContext $context,
        private readonly AuthUrls $authUrls,
    ) {}

    /** @return array<string, mixed> */
    public function forPanel(Panel $panel): array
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
            'panel' => ['key' => $panel->key(), 'label' => $panel->label(), 'navigation' => $navigation, 'account' => $panel->account() === null ? null : ['url' => route("laraloop.{$panel->key()}.account.show", absolute: false)], 'logout' => $logout === null ? null : ['url' => $logout, 'csrfToken' => csrf_token()]],
            'localization' => $this->catalog->data(),
        ];
    }
}
