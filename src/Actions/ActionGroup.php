<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use InvalidArgumentException;

/** @internal Existing declaration groups, not an extension registry. */
enum ActionGroup: string
{
    case Standalone = 'Table.standaloneActions';
    case Bulk = 'Table.bulkActions';
    case Row = 'Table.rowActions';
    case Detail = 'Detail.actions';
    case Form = 'Form.actions';
    case HasOneCreate = 'HasOne.createAction';

    public static function resolve(string $group): self
    {
        return self::tryFrom($group) ?? throw new InvalidArgumentException('Unknown action group: '.$group);
    }

    public function target(): string
    {
        return match ($this) {
            self::Standalone, self::HasOneCreate => 'standalone',
            self::Bulk => 'bulk',
            default => 'record',
        };
    }

    public function allowsPrimary(): bool
    {
        return $this !== self::Bulk && $this !== self::Row;
    }
}
