<?php

declare(strict_types=1);

namespace Laraloop\Search;

use Closure;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

final class GlobalSearch
{
    /** @var list<string> */
    private array $attributes = [];

    private int $limit = 5;

    private ?Closure $description = null;

    public static function make(): self
    {
        return new self;
    }

    /** @param array<mixed> $attributes Direct text columns, not accessors or relation paths. */
    public function searchable(array $attributes): self
    {
        if ($attributes === [] || ! array_is_list($attributes)) {
            throw new InvalidArgumentException('GlobalSearch requires a non-empty list of columns.');
        }
        foreach ($attributes as $attribute) {
            if (! is_string($attribute) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $attribute)) {
                throw new InvalidArgumentException('GlobalSearch attributes must be plain column names.');
            }
        }
        $this->attributes = array_values(array_unique($attributes));

        return $this;
    }

    public function limit(int $limit): self
    {
        if ($limit < 1) {
            throw new InvalidArgumentException('GlobalSearch limit must be positive.');
        }
        $this->limit = $limit;

        return $this;
    }

    /** Receives an authorized model of this Resource; returns string or null. */
    public function descriptionUsing(Closure $callback): self
    {
        $this->description = $callback;

        return $this;
    }

    /** @return list<string> */
    public function attributes(): array
    {
        if ($this->attributes === []) {
            throw new InvalidArgumentException('GlobalSearch requires searchable columns.');
        }

        return $this->attributes;
    }

    public function candidateLimit(): int
    {
        return $this->limit;
    }

    public function description(Model $record): ?string
    {
        return $this->description === null ? null : ($this->description)($record);
    }
}
