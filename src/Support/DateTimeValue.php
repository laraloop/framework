<?php

declare(strict_types=1);

namespace Laraloop\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

/** @internal Explicit local input parsing and immutable Eloquent date-time reading. */
final class DateTimeValue
{
    public static function timezone(?string $timezone = null): string
    {
        $timezone ??= config('app.timezone');
        if (! is_string($timezone) || $timezone === '' || ! in_array($timezone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)) {
            throw new InvalidArgumentException('A valid date-time timezone is required.');
        }

        return $timezone;
    }

    public static function date(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            throw new InvalidArgumentException('Expected a calendar date.');
        }
        self::exact($value, 'Y-m-d', 'UTC');

        return $value;
    }

    public static function local(mixed $value, string $timezone): CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}(?::[0-9]{2})?$/D', $value)) {
            throw new InvalidArgumentException('Expected a local date-time.');
        }
        $value = strlen($value) === 16 ? $value.':00' : $value;

        $date = self::exact($value, 'Y-m-d\TH:i:s', self::timezone($timezone));
        // The local value and its stored representation must both fit the calendar domain.
        $storedYear = $date->setTimezone(self::timezone())->year;
        if ($storedYear < 1 || $storedYear > 9999) {
            throw new InvalidArgumentException('Converted date-time year must be between 0001 and 9999.');
        }

        return $date;
    }

    public static function read(mixed $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            $date = CarbonImmutable::instance($value);
        } else {
            if (! is_string($value) || ! preg_match('/^(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}[ T][0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]{1,6})?(?:Z|[+-](?:[01][0-9]|2[0-3]):[0-5][0-9])?$/D', $value)) {
                throw new InvalidArgumentException('Expected an Eloquent date-time value.');
            }
            $value = str_replace(['T', 'Z'], [' ', '+00:00'], $value);
            $hasOffset = preg_match('/[+-][0-9]{2}:[0-9]{2}$/D', $value) === 1;
            $hasFraction = str_contains($value, '.');
            if ($hasFraction) {
                $value = preg_replace_callback('/\.([0-9]{1,6})/', fn (array $m): string => '.'.str_pad($m[1], 6, '0'), $value) ?? throw new InvalidArgumentException('Invalid date-time fraction.');
            }
            $date = self::exact($value, 'Y-m-d H:i:s'.($hasFraction ? '.u' : '').($hasOffset ? 'P' : ''), self::timezone());
        }
        if ($date->year < 1 || $date->year > 9999) {
            throw new InvalidArgumentException('Date-time year must be between 0001 and 9999.');
        }

        return $date;
    }

    private static function exact(string $value, string $format, string $timezone): CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat('!'.$format, $value, $timezone);
        } catch (\Exception $error) {
            throw new InvalidArgumentException('Invalid temporal value.', previous: $error);
        }
        // PHP also normalizes DST gaps without warnings: compare the local round trip.
        if ($date === null || $date->format($format) !== $value) {
            throw new InvalidArgumentException('Invalid temporal value.');
        }

        return $date;
    }
}
