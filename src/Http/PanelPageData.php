<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Laraloop\Auth\AuthUrls;
use Laraloop\Localization\UiCatalog;
use Laraloop\Navigation\PanelNavigation;
use Laraloop\Navigation\PanelSwitcher;
use Laraloop\Panels\Panel;
use Laraloop\Search\GlobalSearchResults;

/** @internal Request-scoped presentation shared by protected Panel pages. */
final class PanelPageData
{
    public function __construct(
        private readonly PanelNavigation $navigation,
        private readonly PanelSwitcher $switcher,
        private readonly UiCatalog $catalog,
        private readonly AuthUrls $authUrls,
    ) {}

    /** @return array<string, mixed> */
    public function forPanel(Panel $panel, ?string $activeNavigationKey = null): array
    {
        $localization = $this->catalog->data();
        $navigation = $this->navigation->forPanel($panel, $localization['messages']['@laraloop.shell.resources']);
        $label = $panel->label();
        $icon = $panel->icon();
        $switcher = $this->switcher->forPanel($panel, $label, $icon);

        $themes = $panel->themeOptions();
        $guard = $panel->guard();
        $user = request()->user($guard);
        $appearance = null;
        if ($themes !== [] && $user !== null) {
            $provider = config("auth.guards.$guard.provider") ?? $guard;
            $appearance = [
                'userKey' => hash('sha256', json_encode([$provider, $user::class, (string) $user->getAuthIdentifier()], JSON_THROW_ON_ERROR)),
                'themes' => array_keys($themes),
            ];
        }
        $logout = $this->authUrls->logout($panel);

        return [
            'panel' => [
                'key' => $panel->key(),
                'label' => $label,
                'theme' => $panel->theme(),
                'appearance' => $appearance,
                'icon' => $icon,
                'switcher' => $switcher,
                'activeNavigationKey' => $activeNavigationKey,
                'navigation' => $navigation['nodes'],
                'search' => [
                    'recordsUrl' => $navigation['searchable'] ? route("laraloop.{$panel->key()}.search.index", absolute: false) : null,
                    'minQueryLength' => GlobalSearchResults::MIN_QUERY_LENGTH,
                ],
                'account' => $panel->account() === null ? null : ['url' => route("laraloop.{$panel->key()}.account.index", absolute: false)],
                'notifications' => $panel->hasDatabaseNotifications() ? [
                    'listUrl' => route("laraloop.{$panel->key()}.notifications.index", absolute: false),
                    'unreadCountUrl' => route("laraloop.{$panel->key()}.notifications.unread-count", absolute: false),
                    'markAllReadUrl' => route("laraloop.{$panel->key()}.notifications.read-all", absolute: false),
                ] : null,
                'logout' => $logout === null ? null : ['url' => $logout, 'csrfToken' => csrf_token()],
            ],
            'localization' => $localization,
        ];
    }
}
