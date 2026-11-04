<?php

declare(strict_types=1);

namespace Laraloop\Support;

use InvalidArgumentException;

/** @internal Web destinations for readonly Link and Image presentations. */
final class PresentationUrl
{
    public static function validate(mixed $value, string $key): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value) && preg_match('/[\\x00-\\x20\\x7f\\s\\\\]/u', $value) === 0) {
            if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
                return $value;
            }
            if (preg_match('/^https?:\\/\\//i', $value) && filter_var($value, FILTER_VALIDATE_URL) !== false) {
                return $value;
            }
        }
        throw new InvalidArgumentException("Presentation [{$key}] requires an HTTP(S) URL or a root-relative path.");
    }
}
