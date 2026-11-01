<?php

declare(strict_types=1);

namespace Laraloop\Widgets;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

abstract class Widget
{
    private ?string $label = null;

    private ?string $description = null;

    private ?string $ability = null;

    /** @var list<int> */
    private array $periods = [];

    private ?int $defaultPeriod = null;

    final public function __construct(public readonly string $name)
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $name)) {
            throw new InvalidArgumentException('Widget name requires letters, digits, hyphens or underscores.');
        }
        $this->setUp();
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    protected function setUp(): void {}

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function authorize(string $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    public function allows(): bool
    {
        return $this->ability === null || Gate::allows($this->ability);
    }

    /** @param array<mixed> $days */
    public function periods(array $days, ?int $default = null): static
    {
        if ($days === [] || ! array_is_list($days) || count(array_unique($days, SORT_REGULAR)) !== count($days)) {
            throw new InvalidArgumentException('Widget periods require distinct positive integers.');
        }
        foreach ($days as $day) {
            if (! is_int($day) || $day <= 0) {
                throw new InvalidArgumentException('Widget periods require distinct positive integers.');
            }
        }
        if ($default !== null && ! in_array($default, $days, true)) {
            throw new InvalidArgumentException('Default period must be offered.');
        }
        $this->periods = $days;
        $this->defaultPeriod = $default ?? $days[0];

        return $this;
    }

    abstract public function type(): string;

    /** @return array<string, mixed> */
    public function props(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    abstract protected function resolveData(WidgetContext $context): array;

    /** @return array<string, mixed> */
    public function toData(WidgetContext $context, string $reloadUrl, bool $readPeriod = false): array
    {
        abort_unless($this->allows(), 403);
        $selected = $this->defaultPeriod;
        if ($readPeriod && $context->request->query->has('period')) {
            $validated = validator($context->request->query(), ['period' => ['bail', 'required', 'integer', Rule::in($this->periods)]])->validate();
            $selected = (int) $validated['period'];
        }
        $period = $selected === null ? null : new WidgetPeriod($selected, $context->now);
        $resolved = new WidgetContext($context->request, $context->panel, $context->now, $period);

        return [
            'key' => $this->name, 'type' => $this->type(), 'label' => $this->label ?? Str::headline($this->name),
            'description' => $this->description, 'props' => (object) $this->props(),
            'periods' => $period === null ? null : ['options' => array_map(fn (int $day) => ['value' => $day, 'label' => __('laraloop::messages.widget_period', ['days' => $day])], $this->periods), 'selected' => $selected],
            'periodLabel' => $period === null ? null : __('laraloop::messages.widget_period', ['days' => $period->days]),
            'reloadUrl' => $reloadUrl, 'data' => $this->resolveData($resolved),
        ];
    }
}
