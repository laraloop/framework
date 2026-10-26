<?php

declare(strict_types=1);

namespace Laraloop\Tables\Data;

final class TableQueryData
{
    /** @param array<string, mixed> $config
     * @param list<array<string, mixed>> $filters
     * @param array{key:?string, direction:'asc'|'desc'}|null $effectiveSort
     * @param list<array{source:'filters'|'sort'|'page'|'per_page'|'selection', condition:?int, message:string}> $errors */
    public function __construct(
        public array $config,
        public array $filters = [],
        public ?string $requestedSort = null,
        public ?int $requestedPerPage = null,
        public ?array $effectiveSort = null,
        public array $errors = [],
    ) {}

    public function valid(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['config' => $this->config, 'filters' => $this->filters, 'requestedSort' => $this->requestedSort, 'requestedPerPage' => $this->requestedPerPage, 'effectiveSort' => $this->effectiveSort, 'valid' => $this->valid(), 'errors' => $this->errors];
    }
}
