<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Details\Data\EntryData;
use Laraloop\Uploads\FileReadContext;
use Laraloop\Uploads\StoredFilePresentation;

abstract class Entry
{
    protected ?string $label = null;

    final public function __construct(public readonly string $key) {}

    public static function make(string $key): static
    {
        return new static($key);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    abstract public function type(): string;

    protected function resolveValue(Model $record): mixed
    {
        return $record->getAttribute($this->key);
    }

    /** @return array<string, mixed> */
    abstract public function content(Model $record): array;

    /** @return array<string, mixed> */
    protected function props(): array
    {
        return [];
    }

    public function toData(Model $record, ?FileReadContext $context = null): EntryData
    {
        return new EntryData($this->key, $this->type(), $this->label ?? $this->key, $this->props(), $this instanceof StoredFilePresentation ? $this->contentFor($record, $context) : $this->content($record));
    }
}
