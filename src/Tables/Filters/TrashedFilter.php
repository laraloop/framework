<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class TrashedFilter extends Filter
{
    public static function make(string $name = 'trashed'): static
    {
        return new static($name);
    }

    public function getLabel(): string
    {
        return $this->label ?? __('laraloop::messages.deletion_status');
    }

    protected function supportedOperators(): array
    {
        return [Operator::IS];
    }

    protected function defaultOperator(): string
    {
        return Operator::IS;
    }

    protected function valueDefinition(string $operator): array
    {
        return ['type' => 'enum', 'values' => [
            ['value' => 'active', 'label' => __('laraloop::messages.active')],
            ['value' => 'trashed', 'label' => __('laraloop::messages.deleted')],
            ['value' => 'all', 'label' => __('laraloop::messages.all')],
        ]];
    }

    public function validationRules(string $operator): array
    {
        return ['value' => ['required', 'string', Rule::in(['active', 'trashed', 'all'])]];
    }

    public function applyUsing(Closure $callback): static
    {
        throw new InvalidArgumentException('TrashedFilter cannot replace its scope behavior.');
    }

    public function validateModel(Model $model): void
    {
        if (! in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            throw new InvalidArgumentException('TrashedFilter requires a SoftDeletes model.');
        }
    }

    protected function prepareQuery(Builder $query): void
    {
        $query->withoutGlobalScope(SoftDeletingScope::class);
    }

    protected function applyValue(Builder $query, mixed $value, string $operator): void
    {
        $model = $query->getModel();
        if (! method_exists($model, 'getQualifiedDeletedAtColumn')) {
            throw new InvalidArgumentException('TrashedFilter requires a SoftDeletes model.');
        }
        $column = $model->getQualifiedDeletedAtColumn();
        if ($value === 'active') {
            $query->whereNull($column);
        } elseif ($value === 'trashed') {
            $query->whereNotNull($column);
        }
    }
}
