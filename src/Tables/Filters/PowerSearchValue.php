<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** @internal Native token shape and decoding; application rules belong to Filter. */
final class PowerSearchValue
{
    /** Shape guards protect native renderers; application rules remain in Filter.
     * @param array<string, mixed> $value */
    public static function representable(array $value, string $type): bool
    {
        if (($value['type'] ?? null) !== $type) {
            return false;
        }

        return match ($type) {
            'empty' => true,
            'integer', 'float' => (is_int($value['value'] ?? null) || is_float($value['value'] ?? null)) && is_finite((float) $value['value']),
            'string', 'enum', 'custom', 'time' => is_string($value['value'] ?? null),
            'enum_list' => is_array($value['value'] ?? null)
                && array_is_list($value['value'])
                && count(array_filter($value['value'], 'is_string')) === count($value['value']),
            'date_range' => self::absoluteDate($value['value']['start'] ?? null) && self::absoluteDate($value['value']['end'] ?? null),
            default => false,
        };
    }

    private static function absoluteDate(mixed $part): bool
    {
        return is_array($part)
            && ($part['type'] ?? null) === 'ABSOLUTE'
            && (is_int($part['unixSeconds'] ?? null) || is_float($part['unixSeconds'] ?? null))
            && $part['unixSeconds'] >= -62135596800
            && $part['unixSeconds'] <= 253402214400;
    }

    /** Validate the native payload before decoding it for the filter's rules.
     * @param array<string, mixed> $native */
    public static function decode(array $native, string $type): mixed
    {
        $rules = ['type' => ['required', Rule::in([$type])]];
        if ($type === 'empty') {
            $rules['value'] = ['prohibited'];
        } elseif ($type === 'date_range') {
            $rules += [
                'value' => ['required', 'array:start,end'],
                'value.start' => ['required', 'array:type,unixSeconds'],
                'value.end' => ['required', 'array:type,unixSeconds'],
            ];
            foreach (['start', 'end'] as $part) {
                $rules["value.$part.type"] = ['required', Rule::in(['ABSOLUTE'])];
                $rules["value.$part.unixSeconds"] = ['required', 'integer', 'between:-62135596800,253402214400', function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_numeric($value) && (float) $value % 86400 !== 0) {
                        $fail(__('laraloop::messages.utc_date'));
                    }
                }];
            }
        } elseif (in_array($type, ['integer', 'float'], true)) {
            $rules['value'] = ['required', function (string $attribute, mixed $value, Closure $fail): void {
                if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                    $fail(__('validation.numeric', ['attribute' => $attribute]));
                }
            }];
        } elseif ($type === 'enum_list') {
            $rules += ['value' => ['present', 'array', 'list'], 'value.*' => ['string']];
        } else {
            $rules['value'] = ['present', 'string', ...($type === 'custom' ? ['json'] : [])];
        }
        Validator::make($native, $rules)->validate();
        $value = $native['value'] ?? null;
        if ($type === 'custom') {
            $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } elseif ($type === 'date_range') {
            $value = [
                'start' => gmdate('Y-m-d', (int) $value['start']['unixSeconds']),
                'end' => gmdate('Y-m-d', (int) $value['end']['unixSeconds']),
            ];
        }

        return $value;
    }
}
