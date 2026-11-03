<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

abstract class Filter
{
    protected ?string $label = null;

    /** @var list<string>|null */
    private ?array $operators = null;

    private bool $quickFilter = false;

    public function quickFilter(bool $enabled = true): static
    {
        $this->quickFilter = $enabled;

        return $this;
    }

    private ?Closure $applyCallback = null;

    final public function __construct(public readonly string $name) {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->name;
    }

    /** @return list<string> */
    abstract protected function supportedOperators(): array;

    abstract protected function defaultOperator(): string;

    /** @param list<string> $operators */
    public function operators(array $operators): static
    {
        if ($operators === [] || count($operators) !== count(array_unique($operators)) || array_diff($operators, $this->supportedOperators()) !== []) {
            throw new InvalidArgumentException('Invalid operators for filter '.$this->name.'.');
        }
        $this->operators = $operators;

        return $this;
    }

    /** @return list<string> */
    public function getOperators(): array
    {
        return $this->operators ?? [$this->defaultOperator()];
    }

    public function applyUsing(Closure $callback): static
    {
        $this->applyCallback = $callback;

        return $this;
    }

    /** @return array<string, mixed> */
    abstract protected function valueDefinition(string $operator): array;

    /** @return array<string, mixed> */
    public function toData(): array
    {
        $default = $this->getOperators()[0];
        if ($this->quickFilter) {
            $value = $this->valueDefinition($default);
            $custom = $value['type'] === 'custom' && is_string($value['renderer'] ?? null)
                && trim($value['renderer']) !== '' && is_array($value['props'] ?? null);
            if (! in_array($value['type'], ['enum', 'enum_list'], true) && ! $custom) {
                throw new InvalidArgumentException('Filter ['.$this->name.'] quickFilter requires enum, enum_list or a custom renderer with props.');
            }
        }
        $labels = [
            Operator::NOT_CONTAINS => __('laraloop::messages.not_contains'),
            Operator::STARTS_WITH => __('laraloop::messages.starts_with'),
            Operator::ENDS_WITH => __('laraloop::messages.ends_with'),
            Operator::GREATER_THAN => __('laraloop::messages.greater_than'),
            Operator::GREATER_THAN_OR_EQUAL => __('laraloop::messages.greater_than_or_equal'),
            Operator::LESS_THAN => __('laraloop::messages.less_than'),
            Operator::LESS_THAN_OR_EQUAL => __('laraloop::messages.less_than_or_equal'),
            Operator::CONTAINS => __('laraloop::messages.contains'),
            Operator::BEFORE => __('laraloop::messages.before'),
            Operator::AFTER => __('laraloop::messages.after'),
            Operator::IS => __('laraloop::messages.is'),
            Operator::IS_NOT => __('laraloop::messages.is_not'),
            Operator::IS_ONE_OF => __('laraloop::messages.is_one_of'),
            Operator::IS_NOT_ONE_OF => __('laraloop::messages.is_not_one_of'),
            Operator::BETWEEN => __('laraloop::messages.between'),
            Operator::NOT_BETWEEN => __('laraloop::messages.not_between'),
            Operator::IS_NULL => __('laraloop::messages.is_null'),
            Operator::IS_NOT_NULL => __('laraloop::messages.is_not_null'),
        ];

        return [
            'key' => $this->name,
            'quickFilter' => $this->quickFilter,
            'label' => $this->getLabel(),
            'defaultOperator' => $this->getOperators()[0],
            'operators' => array_map(fn (string $operator) => [
                'key' => $operator,
                'label' => $labels[$operator] ?? $operator,
                'value' => $this->valueDefinition($operator),
            ], $this->getOperators()),
        ];
    }

    /** Rules use `value` as their root, including nested values.
     * @return array<string, mixed> */
    abstract public function validationRules(string $operator): array;

    /** @param array<string, mixed> $native */
    final public function validate(array $native, string $operator): mixed
    {
        $type = $this->valueDefinition($operator)['type'];
        $value = PowerSearchValue::decode($native, $type);
        Validator::make(['value' => $value], $this->validationRules($operator), [], ['value' => $this->getLabel()])->validate();

        return $this->normalize($value, $operator);
    }

    protected function normalize(mixed $value, string $operator): mixed
    {
        return $value;
    }

    /** @param Builder<Model> $query */
    final public function apply(Builder $query, mixed $value, string $operator): void
    {
        $this->validateModel($query->getModel());
        $this->prepareQuery($query);
        // Nest every callback too: an application OR must not escape the resource scope.
        $query->where(function (Builder $nested) use ($value, $operator): void {
            if ($this->applyCallback !== null) {
                ($this->applyCallback)($nested, $value, $operator);
            } elseif ($operator === Operator::IS_NULL) {
                $nested->whereNull($nested->getModel()->qualifyColumn($this->name));
            } elseif ($operator === Operator::IS_NOT_NULL) {
                $nested->whereNotNull($nested->getModel()->qualifyColumn($this->name));
            } else {
                $this->applyValue($nested, $value, $operator);
            }
        });
    }

    /** @internal Validate model-dependent filter configuration before SQL. */
    public function validateModel(Model $model): void {}

    /** @param Builder<Model> $query */
    protected function prepareQuery(Builder $query): void {}

    /** @param Builder<Model> $query */
    abstract protected function applyValue(Builder $query, mixed $value, string $operator): void;
}
