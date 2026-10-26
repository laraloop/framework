<?php

declare(strict_types=1);

namespace Laraloop\Tables\Selection;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use JsonException;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;

/** Internal selection descriptor shared by Index reads and bulk commands. */
final class ResourceSelection
{
    /** @param array{mode:'ids', ids:list<string>}|array{mode:'all', included:list<string>, excluded:list<string>} $value */
    private function __construct(private readonly array $value) {}

    public static function fromJson(mixed $json): self
    {
        if (! is_string($json)) {
            throw new InvalidArgumentException('Invalid selection descriptor.');
        }
        try {
            $object = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Invalid selection JSON.');
        }
        if (! $object instanceof \stdClass) {
            throw new InvalidArgumentException('Selection must be an object.');
        }

        return self::fromArray((array) $object);
    }

    public static function fromArray(mixed $value): self
    {
        if (! is_array($value) || ! in_array($value['mode'] ?? null, ['ids', 'all'], true)) {
            throw new InvalidArgumentException('Invalid selection mode.');
        }

        return $value['mode'] === 'ids'
            ? new self(['mode' => 'ids', 'ids' => self::keys($value['ids'] ?? null)])
            : new self(['mode' => 'all', 'included' => self::keys($value['included'] ?? null), 'excluded' => self::keys($value['excluded'] ?? null)]);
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

    /** @return array{mode:'ids', ids:list<string>}|array{mode:'all', included:list<string>, excluded:list<string>} */
    public function toArray(): array
    {
        return $this->value;
    }

    /**
     * Explicit keys that must resolve inside the common scope before a command.
     *
     * @return list<string>
     */
    public function requiredKeys(): array
    {
        return $this->value['mode'] === 'ids'
            ? $this->value['ids']
            : array_values(array_diff($this->value['included'], $this->value['excluded']));
    }

    /** @return Builder<Model> */
    public function query(ResourceConfiguration $config, Request $request, TableQuery $criteria): Builder
    {
        $query = $config->newQuery($request);
        $model = $query->getModel();
        $key = $model->qualifyColumn($model->getRouteKeyName());
        if ($this->value['mode'] === 'ids') {
            return $query->whereIn($key, $this->value['ids']);
        }
        $matching = $config->newQuery($request, true);
        $criteria->applyFilters($matching);
        $matching->reorder()->select($key);

        $included = $this->value['included'];

        return $query->where(function (Builder $union) use ($key, $matching, $included): void {
            $union->whereIn($key, $matching)->orWhereIn($key, $included);
        })->whereNotIn($key, $this->value['excluded']);
    }
}
