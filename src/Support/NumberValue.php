<?php

declare(strict_types=1);

namespace Laraloop\Support;

use Illuminate\Support\Number;
use InvalidArgumentException;

/** @internal Finite numeric model values and ordinary localized display. */
final class NumberValue
{
    public static function prepare(mixed $value): int|float|null
    {
        if ($value === null) {
            return null;
        }
        if ((! is_int($value) && ! is_float($value) && ! is_string($value)) || ! is_numeric($value)) {
            throw new InvalidArgumentException('Expected a finite numeric value or null.');
        }
        $number = is_string($value) ? $value + 0 : $value;
        if (! is_finite((float) $number)) {
            throw new InvalidArgumentException('Expected a finite numeric value.');
        }

        return $number;
    }

    public static function text(mixed $value): ?string
    {
        $number = self::prepare($value);
        if ($number === null) {
            return null;
        }
        $text = Number::format($number, maxPrecision: 15, locale: app()->getLocale());
        if ($text === false) {
            throw new InvalidArgumentException('Unable to format numeric value.');
        }

        return $text;
    }
}
