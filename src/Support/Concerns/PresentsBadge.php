<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Stringable;

trait PresentsBadge
{
    use FormatsText;

    /** @var array<int|string, string> */
    private array $options = [];

    private string|Closure $variant = 'neutral';

    private string|Closure|null $icon = null;

    /** @param array<int|string, string> $options */
    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    /** @param string|Closure(mixed, Model): string $variant */
    public function variant(string|Closure $variant): static
    {
        $this->variant = $variant;

        return $this;
    }

    /** @param string|Closure(mixed, Model): ?string $icon */
    public function icon(string|Closure $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function type(): string
    {
        return 'badge';
    }

    /** @return array{text: ?string, variant: string, icon: ?string} */
    protected function badgeContent(mixed $value, Model $record): array
    {
        $text = $this->formattedText($value, $record, function () use ($value): ?string {
            if ($value === null) {
                return null;
            }
            if (! is_scalar($value) && ! $value instanceof Stringable) {
                throw new InvalidArgumentException("Badge [{$this->key}] requires scalar text or formatUsing().");
            }

            return $this->options[(string) $value] ?? (string) $value;
        });
        $variant = $this->variant instanceof Closure ? ($this->variant)($value, $record) : $this->variant;
        $icon = $this->icon instanceof Closure ? ($this->icon)($value, $record) : $this->icon;
        if (! is_string($variant) || trim($variant) === '') {
            throw new InvalidArgumentException("Badge [{$this->key}] requires a nonempty variant name.");
        }
        if ($icon !== null && (! is_string($icon) || trim($icon) === '')) {
            throw new InvalidArgumentException("Badge [{$this->key}] requires an icon name or null.");
        }

        return compact('text', 'variant', 'icon');
    }
}
