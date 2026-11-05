<?php

declare(strict_types=1);

namespace Laraloop\Tables;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Tables\Columns\Column;
use Laraloop\Tables\Data\TableData;
use Laraloop\Tables\Filters\Filter;
use Laraloop\Tables\Filters\SearchFilter;

final class Table
{
    private ?string $rowAction = null;

    public function rowAction(string $name): self
    {
        $this->rowAction = $name;

        return $this;
    }

    /** @var list<Action> */
    private array $standaloneActions = [];

    /** @param list<Action> $actions */
    public function standaloneActions(array $actions): self
    {
        $this->standaloneActions = $actions;

        return $this;
    }

    /** @return array<string, Action> */
    public function getStandaloneActions(?Model $model = null): array
    {
        return Action::definitions($this->standaloneActions, 'Table.standaloneActions', $model);
    }

    /** @var list<Action> */
    private array $rowActions = [];

    /** @param list<Action> $actions */
    public function rowActions(array $actions): self
    {
        $this->rowActions = $actions;

        return $this;
    }

    /** @return array<string, Action> */
    public function getRowActions(?Model $model = null): array
    {
        $actions = Action::definitions($this->rowActions, 'Table.rowActions', $model);
        if ($this->rowAction !== null && (! isset($actions[$this->rowAction]) || ! in_array($actions[$this->rowAction]->navigation(), ['show', 'edit'], true))) {
            throw new InvalidArgumentException('Table.rowAction ['.$this->rowAction.'] must reference a declared View/Edit row action.');
        }

        return $actions;
    }

    /** @var list<Action> */
    private array $bulkActions = [];

    /** @param list<Action> $actions */
    public function bulkActions(array $actions): self
    {
        $this->bulkActions = $actions;

        return $this;
    }

    /** @return array<string, Action> */
    public function getBulkActions(?Model $model = null): array
    {
        return Action::definitions($this->bulkActions, 'Table.bulkActions', $model);
    }

    /** @var list<Column> */
    private array $columns = [];

    public const SEARCH_KEY = '__search';

    /** @var list<string> */
    private array $searchAttributes = [];

    /** @var list<Filter> */
    private array $filters = [];

    /** @var array{attribute:string, direction:'asc'|'desc'}|null */
    private ?array $defaultSort = null;

    private int $defaultPerPage = 25;

    /** @var list<int> */
    private array $pageSizeOptions = [10, 25, 50, 100];

    /** @param array<mixed> $options Options validated as a non-empty list of distinct positive integers. */
    public function pagination(int $default = 25, array $options = [10, 25, 50, 100]): self
    {
        if (! array_is_list($options) || $options === [] || $default <= 0) {
            throw new InvalidArgumentException('Pagination requires distinct positive integer options including the default.');
        }

        $pageSizeOptions = [];
        foreach ($options as $option) {
            if (! is_int($option) || $option <= 0 || in_array($option, $pageSizeOptions, true)) {
                throw new InvalidArgumentException('Pagination requires distinct positive integer options including the default.');
            }
            $pageSizeOptions[] = $option;
        }
        if (! in_array($default, $pageSizeOptions, true)) {
            throw new InvalidArgumentException('Pagination requires distinct positive integer options including the default.');
        }
        $this->defaultPerPage = $default;
        $this->pageSizeOptions = $pageSizeOptions;

        return $this;
    }

    /** @internal
     * @return list<string> */
    public function searchAttributes(): array
    {
        return $this->searchAttributes;
    }

    /** @internal */
    public function assertRecordPickerCompatible(): void
    {
        if ($this->rowAction !== null || $this->standaloneActions !== [] || $this->rowActions !== [] || $this->bulkActions !== [] || $this->filters !== []) {
            throw new InvalidArgumentException('Record picker Table supports only columns, search, sort and pagination.');
        }
    }

    public function getDefaultPerPage(): int
    {
        return $this->defaultPerPage;
    }

    /** @return list<int> */
    public function getPageSizeOptions(): array
    {
        return $this->pageSizeOptions;
    }

    /** @param list<string> $attributes */
    public function searchable(array $attributes): self
    {
        $this->searchAttributes = $attributes;

        return $this;
    }

    public function defaultSort(string $attribute, string $direction = 'asc'): self
    {
        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException('Invalid default sort direction.');
        }
        $this->defaultSort = ['attribute' => $attribute, 'direction' => $direction];

        return $this;
    }

    /** @param list<Filter> $filters */
    public function filters(array $filters): self
    {
        $keys = array_map(fn (Filter $filter) => $filter->name, $filters);
        if (in_array(self::SEARCH_KEY, $keys, true) || count($keys) !== count(array_unique($keys))) {
            throw new InvalidArgumentException('Duplicate or reserved filter key.');
        }
        $this->filters = $filters;

        return $this;
    }

    /** @return list<Column> */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /** @return array{attribute:string, direction:'asc'|'desc'}|null */
    public function getDefaultSort(): ?array
    {
        return $this->defaultSort;
    }

    /** @return array<string, Filter> */
    public function getFilters(): array
    {
        $filters = $this->filters;
        if ($this->searchAttributes !== []) {
            $filters[] = SearchFilter::make(self::SEARCH_KEY)->label(__('laraloop::messages.search'))->attributes($this->searchAttributes);
        }

        return array_column($filters, null, 'name');
    }

    /** @return array<string, mixed> */
    public function searchConfig(): array
    {
        return [
            'name' => __('laraloop::messages.search_and_filter'),
            'fields' => array_values(array_map(fn (Filter $filter) => $filter->toData(), $this->getFilters())),
            ...($this->searchAttributes === [] ? [] : ['contentSearchFieldKey' => self::SEARCH_KEY]),
        ];
    }

    public static function make(): self
    {
        return new self;
    }

    /** @param list<Column> $columns */
    public function columns(array $columns): self
    {
        $keys = array_map(fn (Column $column) => $column->key, $columns);
        if (count($keys) !== count(array_unique($keys))) {
            throw new InvalidArgumentException('Duplicate column key.');
        }
        $this->columns = $columns;

        return $this;
    }

    /** @param iterable<Model> $records
     * @param array{page:int, perPage:int, total:int} $pagination */
    public function toData(iterable $records, array $pagination, ?ResourceReadContext $context = null): TableData
    {
        $this->getRowActions();

        return new TableData(TableCells::columns($this->columns, $context), TableCells::rows($this->columns, $records, $context), [...$pagination, 'pageSizeOptions' => $this->pageSizeOptions], $this->rowAction);
    }

    /** @internal A Widget only consumes column definitions; never resolve operational callbacks. */
    public function assertWidgetCompatible(): void
    {
        if ($this->rowAction !== null || $this->standaloneActions !== [] || $this->rowActions !== [] || $this->bulkActions !== [] || $this->searchAttributes !== [] || $this->filters !== [] || $this->defaultSort !== null) {
            throw new InvalidArgumentException('TableWidget does not support Table search, filters, actions, rowAction or defaultSort.');
        }
    }
}
