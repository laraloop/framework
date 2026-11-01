<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use InvalidArgumentException;

/** @internal Shared group identities and the finite categorical palette. */
final class WidgetGroups
{
    private const COLORS = ['blue', 'teal', 'green', 'orange', 'red', 'neutral'];

    public static function normalize(mixed $key): ?string
    {
        if ($key !== null && ! is_string($key) && ! is_int($key) && ! is_bool($key)) {
            throw new InvalidArgumentException('Widget groups require string, integer or null keys.');
        }

        return $key === null ? null : (string) (is_bool($key) ? (int) $key : $key);
    }

    public static function identity(?string $key): string
    {
        return $key === null ? 'n:' : 's:'.$key;
    }

    public static function compare(?string $a, ?string $b): int
    {
        return $a === null ? ($b === null ? 0 : 1) : ($b === null ? -1 : strcmp($a, $b));
    }

    public static function color(?string $color, ?string $key): string
    {
        if ($color !== null && ! in_array($color, self::COLORS, true)) {
            throw new InvalidArgumentException('Unsupported Widget color.');
        }

        return $color ?? ($key === null ? 'neutral' : self::COLORS[crc32(self::identity($key)) % count(self::COLORS)]);
    }

    public static function label(?string $key): string
    {
        return $key ?? __('laraloop::messages.widget_null_group');
    }
}
