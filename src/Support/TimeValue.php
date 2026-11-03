<?php

declare(strict_types=1);

namespace Laraloop\Support;

use DateTimeInterface;
use InvalidArgumentException;

/** @internal Clock time only, with no date or timezone conversion. */
final class TimeValue
{
    public static function input(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D', $value)) {
            throw new InvalidArgumentException('Expected a clock time.');
        }

        return strlen($value) === 5 ? $value.':00' : $value;
    }

    public static function read(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }
        // Persisted fractions are not editable, but an unchanged fill preserves them.
        if (is_string($value) && preg_match('/^(.{8})\.[0-9]{1,6}$/D', $value, $parts)) {
            $value = $parts[1];
        }

        return self::input($value);
    }
}
