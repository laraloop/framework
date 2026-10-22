<?php

declare(strict_types=1);

namespace Laraloop\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class DateValue
{
    public static function iso(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value instanceof DateTimeInterface ? $value->format('Y-m-d') : CarbonImmutable::parse((string) $value)->format('Y-m-d');
    }

    public static function text(mixed $value): ?string
    {
        $iso = self::iso($value);
        if ($iso === null) {
            return null;
        }
        $date = CarbonImmutable::parse($iso);
        $date->locale(app()->getLocale());

        return $date->translatedFormat('j F Y');
    }
}
