<?php

declare(strict_types=1);

namespace Laraloop\Navigation;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

/** @internal Registered destinations evaluated with their own identity, without changing the route. */
final class PanelSwitcher
{
    public function __construct(private readonly PanelRegistry $panels) {}

    /** @return list<array{key: string, label: string, icon: ?string, url: ?string}> */
    public function forPanel(Panel $panel, string $label, ?string $icon): array
    {
        $targets = [];
        $classes = $panel->switchablePanels();
        foreach ($classes as $class) {
            $target = $this->panels->resolvePanel($class);
            if (isset($targets[$target->key()])) {
                throw new InvalidArgumentException('Duplicate switchable Panel: '.$class);
            }
            $targets[$target->key()] = $target;
        }
        if (! isset($targets[$panel->key()])) {
            $targets = [$panel->key() => $panel, ...$targets];
        }
        $items = [];
        foreach ($targets as $target) {
            if ($target === $panel) {
                $items[] = ['key' => $panel->key(), 'label' => $label, 'icon' => $icon, 'url' => null];

                continue;
            }
            $guard = Auth::getDefaultDriver();
            try {
                Auth::shouldUse($target->guard());
                $user = Auth::user();
                if ($user === null || ! Gate::forUser($user)->allows('accessLaraloopPanel', $target)) {
                    continue;
                }
                $items[] = ['key' => $target->key(), 'label' => $target->label(), 'icon' => $target->icon(), 'url' => $target->homeUrl()];
            } finally {
                Auth::shouldUse($guard);
            }
        }

        return $items;
    }
}
