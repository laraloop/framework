<?php

declare(strict_types=1);

namespace Laraloop\Panels;

use Illuminate\Support\Str;
use InvalidArgumentException;
use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Navigation\NavigationItem;
use Laraloop\Navigation\NavigationSection;
use Laraloop\Resources\ResourceConfiguration;

abstract class Panel
{
    /** @internal Reserved Select value that restores the Panel default. */
    public const DEFAULT_THEME_OPTION = '@panel';

    final public function __construct() {}

    protected static string $key;

    protected static string $path;

    protected static string $guard = 'web';

    protected static bool $login = false;

    protected static bool $databaseNotifications = false;

    protected static bool $passwordReset = false;

    protected static ?string $passwordBroker = null;

    public function icon(): ?string
    {
        return 'laraloop:layout-panel-left';
    }

    /** @return list<NavigationItem|NavigationSection> */
    public function navigation(): array
    {
        return [];
    }

    /** @return list<class-string<Panel>> */
    public function switchablePanels(): array
    {
        return [];
    }

    public function dashboard(): ?Dashboard
    {
        return null;
    }

    public function account(): ?Account
    {
        return null;
    }

    public function hasDatabaseNotifications(): bool
    {
        return static::$databaseNotifications;
    }

    public function hasLogin(): bool
    {
        return static::$login;
    }

    public function hasPasswordReset(): bool
    {
        return static::$passwordReset;
    }

    public function passwordBroker(): string
    {
        return static::$passwordBroker ?? (string) config('auth.defaults.passwords');
    }

    public function homeUrl(): string
    {
        throw new \LogicException('Define homeUrl() when enabling Panel login.');
    }

    public function loginUrl(): ?string
    {
        return null;
    }

    public function logoutUrl(): ?string
    {
        return null;
    }

    public static function make(): static
    {
        return new static;
    }

    public function key(): string
    {
        return static::$key;
    }

    public function path(): string
    {
        return trim(static::$path, '/');
    }

    public function guard(): string
    {
        return static::$guard;
    }

    public function locale(): string
    {
        return (string) config('app.locale');
    }

    public function theme(): string
    {
        return 'laraloop:neutral';
    }

    /** @return array<array-key, mixed> Ordered map of theme keys to their display labels. */
    public function availableThemes(): array
    {
        return [];
    }

    /**
     * @internal
     *
     * @return array<string, string>
     */
    final public function themeOptions(): array
    {
        $options = [];
        foreach ($this->availableThemes() as $key => $label) {
            if (! is_string($key) || $key === '' || Str::trim($key) !== $key || $key === self::DEFAULT_THEME_OPTION || ! is_string($label) || Str::trim($label) === '') {
                throw new InvalidArgumentException('Expected a nonempty, trimmed theme key and a nonempty label. The key @panel is reserved.');
            }
            $options[$key] = $label;
        }

        return $options;
    }

    abstract public function label(): string;

    /** @return list<ResourceConfiguration> */
    abstract public function resources(): array;
}
