<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Laraloop\Auth\AuthUrls;
use Laraloop\Localization\UiCatalog;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Search\GlobalSearchResults;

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
    public function forPanel(Panel $panel, ?string $activeNavigationKey = null): array
    {
        $navigation = [];
        $searchable = false;
        if (($dashboard = $panel->dashboard()) !== null) {
            $navigation[] = ['key' => 'laraloop:page:dashboard', 'label' => $dashboard->getLabel(), 'icon' => 'laraloop:dashboard', 'url' => route('laraloop.'.$panel->key().'.dashboard.show', absolute: false)];
        }
        foreach ($this->panels->resources($panel->key()) as $item) {
            if ($this->access->allows('viewAny', $item->resource->model())) {
                $searchable = $searchable || $item->resource->globalSearch() !== null;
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
            'panel' => ['key' => $panel->key(), 'label' => $panel->label(), 'activeNavigationKey' => $activeNavigationKey, 'navigation' => $navigation, 'search' => ['recordsUrl' => $searchable ? route("laraloop.{$panel->key()}.search.index", absolute: false) : null, 'minQueryLength' => GlobalSearchResults::MIN_QUERY_LENGTH], 'account' => $panel->account() === null ? null : ['url' => route("laraloop.{$panel->key()}.account.show", absolute: false)], 'notifications' => $panel->hasDatabaseNotifications() ? ['listUrl' => route("laraloop.{$panel->key()}.notifications.index", absolute: false), 'unreadCountUrl' => route("laraloop.{$panel->key()}.notifications.unread-count", absolute: false), 'markAllReadUrl' => route("laraloop.{$panel->key()}.notifications.read-all", absolute: false)] : null, 'logout' => $logout === null ? null : ['url' => $logout, 'csrfToken' => csrf_token()]],
            'localization' => $this->catalog->data(),
        ];
    }
}
