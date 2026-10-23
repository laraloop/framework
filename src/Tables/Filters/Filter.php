<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

abstract class Filter
{
    protected ?string $label = null;

    /** @var list<string>|null */
    private ?array $operators = null;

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
        $labels = ['contains' => __('contains'), 'is' => __('is'), 'is_not' => __('is not'), 'is_one_of' => __('is one of'), 'is_not_one_of' => __('is not one of'), 'between' => __('between'), 'not_between' => __('not between'), 'is_null' => __('is null'), 'is_not_null' => __('is not null')];

        return ['key' => $this->name, 'label' => $this->getLabel(), 'defaultOperator' => $this->getOperators()[0], 'operators' => array_map(fn (string $operator) => ['key' => $operator, 'label' => $labels[$operator] ?? $operator, 'value' => $this->valueDefinition($operator)], $this->getOperators())];
    }

    /** Rules use `value` as their root, including nested values.
     * @return array<string, mixed> */
    abstract public function validationRules(string $operator): array;

    /** @param array<string, mixed> $native */
    final public function validate(array $native, string $operator): mixed
    {
        $type = $this->valueDefinition($operator)['type'];
        $rules = ['type' => ['required', Rule::in([$type])]];
        if ($type === 'empty') {
            $rules['value'] = ['prohibited'];
        } elseif ($type === 'date_range') {
            $rules += ['value' => ['required', 'array:start,end'], 'value.start' => ['required', 'array:type,unixSeconds'], 'value.end' => ['required', 'array:type,unixSeconds']];
            foreach (['start', 'end'] as $part) {
                $rules["value.$part.type"] = ['required', Rule::in(['ABSOLUTE'])];
                $rules["value.$part.unixSeconds"] = ['required', 'integer', 'between:-62135596800,253402214400', function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_numeric($value) && (float) $value % 86400 !== 0) {
                        $fail(__('The date must be a UTC calendar day.'));
                    }
                }];
            }
        } elseif ($type === 'enum_list') {
            $rules += ['value' => ['present', 'array', 'list'], 'value.*' => ['string']];
        } else {
            $rules['value'] = ['present', 'string', ...($type === 'custom' ? ['json'] : [])];
        }
        Validator::make($native, $rules)->validate();
        $value = $native['value'] ?? null;
        if ($type === 'custom') {
            $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } elseif ($type === 'date_range') {
            $value = ['start' => gmdate('Y-m-d', (int) $value['start']['unixSeconds']), 'end' => gmdate('Y-m-d', (int) $value['end']['unixSeconds'])];
        }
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
        // Nest every callback too: an application OR must not escape the resource scope.
        $query->where(function (Builder $nested) use ($value, $operator): void {
            if ($this->applyCallback !== null) {
                ($this->applyCallback)($nested, $value, $operator);
            } elseif ($operator === 'is_null') {
                $nested->whereNull($nested->getModel()->qualifyColumn($this->name));
            } elseif ($operator === 'is_not_null') {
                $nested->whereNotNull($nested->getModel()->qualifyColumn($this->name));
            } else {
                $this->applyValue($nested, $value, $operator);
            }
        });
    }

    /** @param Builder<Model> $query */
    abstract protected function applyValue(Builder $query, mixed $value, string $operator): void;
}
