<?php

declare(strict_types=1);

namespace Laraloop\Tables\Selection;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;

/** Internal selection descriptor for bulk commands in the current Index dataset. */
final class ResourceSelection
{
    /** @param array{mode:'ids', ids:list<string>}|array{mode:'all', excluded:list<string>} $value */
    private function __construct(private readonly array $value) {}

    public static function fromArray(mixed $value): self
    {
        if (! is_array($value) || ! in_array($value['mode'] ?? null, ['ids', 'all'], true)) {
            throw new InvalidArgumentException('Invalid selection mode.');
        }

        return $value['mode'] === 'ids'
            ? new self(['mode' => 'ids', 'ids' => self::keys($value['ids'] ?? null)])
            : new self(['mode' => 'all', 'excluded' => self::keys($value['excluded'] ?? null)]);
    }

    /** @return list<string> */
    private static function keys(mixed $list): array
    {
        if (! is_array($list) || ! array_is_list($list)) {
            throw new InvalidArgumentException('Selection lists are required.');
        }
        foreach ($list as $key) {
            if (! is_string($key) || trim($key) === '') {
                throw new InvalidArgumentException('Selection keys must be non-empty strings.');
            }
        }

        return array_values(array_unique($list));
    }

    /**
     * Explicit keys that must resolve inside the filtered Index dataset before a command.
     *
     * @return list<string>
     */
    public function requiredKeys(): array
    {
        return $this->value['mode'] === 'ids'
            ? $this->value['ids']
            : [];
    }

    /** @return Builder<Model> */
    public function query(ResourceConfiguration $config, Request $request, TableQuery $criteria): Builder
    {
        $query = $config->newQuery($request, true);
        $criteria->applyFilters($query);
        $model = $query->getModel();
        $key = $model->qualifyColumn($model->getRouteKeyName());

        return $this->value['mode'] === 'ids'
            ? $query->whereIn($key, $this->value['ids'])
            : $query->whereNotIn($key, $this->value['excluded']);
    }
}
