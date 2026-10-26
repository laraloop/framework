<?php

declare(strict_types=1);

namespace Laraloop\Tables\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;
use Laraloop\Tables\Data\TableQueryData;
use Laraloop\Tables\Filters\Filter;
use Laraloop\Tables\Filters\PowerSearchValue;
use Laraloop\Tables\Table;
use LogicException;

final class TableQuery
{
    public readonly TableQueryData $data;

    public readonly int $page;

    public readonly int $perPage;

    /** @var list<array{filter:Filter, value:mixed, operator:string}> */
    private array $criteria = [];

    /** @param Request|array<string, mixed> $parameters */
    public function __construct(private readonly Table $table, Request|array $parameters)
    {
        $parameters = $parameters instanceof Request ? $parameters->query() : $parameters;
        $this->data = new TableQueryData($table->searchConfig());
        if (array_key_exists('per_page', $parameters)) {
            $value = $parameters['per_page'];
            $integer = (is_int($value) || is_string($value)) ? filter_var($value, FILTER_VALIDATE_INT) : false;
            if ($integer === false || ! in_array($integer, $table->getPageSizeOptions(), true)) {
                $this->error('per_page', null, __('Invalid page size. Reset criteria to recover.'));
            } else {
                $this->data->requestedPerPage = $integer;
            }
        }
        $this->perPage = $this->data->requestedPerPage ?? $table->getDefaultPerPage();
        $page = array_key_exists('page', $parameters) ? $parameters['page'] : 1;
        $pageValidator = Validator::make(['page' => $page], ['page' => ['required', 'integer', 'min:1', 'max:'.intdiv(PHP_INT_MAX, $this->perPage)]]);
        $this->page = $pageValidator->fails() ? 1 : (int) $page;
        if ($pageValidator->fails()) {
            $this->error('page', null, __('Invalid page. Reset criteria to recover.'));
        }
        if (array_key_exists('sort', $parameters)) {
            $sort = $parameters['sort'];
            $columns = array_filter($table->getColumns(), fn ($column) => $column->isSortable());
            $allowed = array_column($columns, 'key');
            if (! is_string($sort) || ! in_array(str_starts_with($sort, '-') ? substr($sort, 1) : $sort, $allowed, true)) {
                $this->error('sort', null, __('Invalid sort. Reset criteria to recover.'));
            } else {
                $this->data->requestedSort = $sort;
            }
        }
        if (! array_key_exists('filters', $parameters)) {
            return;
        }
        $json = $parameters['filters'];
        if (! is_string($json)) {
            $this->unrepresentable(null);

            return;
        }
        try {
            $decoded = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }
        if (! is_array($decoded)) {
            $this->unrepresentable(null);

            return;
        }
        $conditions = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $definitions = $table->getFilters();
        $representable = true;
        foreach ($decoded as $index => $condition) {
            if (! is_object($condition) || ! is_string($condition->field ?? null) || ! is_string($condition->operator ?? null) || ! is_object($condition->value ?? null)) {
                $this->unrepresentable($index);
                $representable = false;

                continue;
            }
            $filter = $definitions[$condition->field] ?? null;
            if ($filter === null || ! in_array($condition->operator, $filter->getOperators(), true)) {
                $this->unrepresentable($index);
                $representable = false;

                continue;
            }
            /** @var array<string, mixed> $value */
            $value = $conditions[$index]['value'];
            $operatorDefinition = array_values(array_filter($filter->toData()['operators'], fn ($operator) => $operator['key'] === $condition->operator))[0];
            if (! PowerSearchValue::representable($value, $operatorDefinition['value']['type'])) {
                $this->unrepresentable($index);
                $representable = false;

                continue;
            }
            // Ignore UI-only flags, especially isReadOnly: every returned token stays editable.
            $this->data->filters[] = ['field' => $condition->field, 'operator' => $condition->operator, 'value' => $value];
            try {
                $this->criteria[] = ['filter' => $filter, 'operator' => $condition->operator, 'value' => $filter->validate($value, $condition->operator)];
            } catch (ValidationException $exception) {
                $this->error('filters', $index, $filter->getLabel().': '.implode(' ', $exception->validator->errors()->all()));
            }
        }
        if (! $representable) {
            $this->data->filters = [];
        }
    }

    /** @param array<string, mixed> $parameters */
    public static function fromParameters(Table $table, array $parameters): self
    {
        if (array_key_exists('sort', $parameters) && $parameters['sort'] === null) {
            unset($parameters['sort']);
        }

        return new self($table, $parameters);
    }

    /** @param 'filters'|'sort'|'page'|'per_page' $source */
    private function error(string $source, ?int $condition, string $message): void
    {
        $this->data->errors[] = ['source' => $source, 'condition' => $condition, 'message' => $message];
    }

    private function unrepresentable(?int $index): void
    {
        $this->error('filters', $index, __('These criteria cannot be displayed. Reset criteria to recover.'));
    }

    /** @param Builder<Model> $query */
    public function apply(Builder $query): void
    {
        $this->applyFilters($query);
        $this->applySort($query);
    }

    /** @param Builder<Model> $query */
    public function applyFilters(Builder $query): void
    {
        if (! $this->data->valid()) {
            throw new LogicException('Cannot apply invalid table criteria.');
        }
        foreach ($this->criteria as $criterion) {
            $criterion['filter']->apply($query, $criterion['value'], $criterion['operator']);
        }
    }

    /** @param Builder<Model> $query */
    public function applySort(Builder $query): void
    {
        if (! $this->data->valid()) {
            throw new LogicException('Cannot apply invalid table criteria.');
        }
        $model = $query->getModel();
        $sort = $this->data->requestedSort;
        $default = $this->table->getDefaultSort();
        $attribute = $sort !== null ? (str_starts_with($sort, '-') ? substr($sort, 1) : $sort) : ($default['attribute'] ?? $model->getKeyName());
        $direction = $sort !== null ? (str_starts_with($sort, '-') ? 'desc' : 'asc') : ($default['direction'] ?? 'asc');
        $query->reorder()->orderBy($model->qualifyColumn($attribute), $direction);
        if ($model->qualifyColumn($attribute) !== $model->getQualifiedKeyName()) {
            $query->orderBy($model->getQualifiedKeyName());
        }
        $visible = array_column($this->table->getColumns(), 'key');
        $this->data->effectiveSort = ['key' => in_array($attribute, $visible, true) ? $attribute : null, 'direction' => $direction];
    }
}
