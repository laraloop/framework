<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;

trait FormatsText
{
    /** @var (Closure(mixed, Model): ?string)|null */
    private ?Closure $formatter = null;

    /** @param Closure(mixed, Model): ?string $callback */
    public function formatUsing(Closure $callback): static
    {
        $this->formatter = $callback;

        return $this;
    }

    /** @param Closure(): ?string $default */
    protected function formattedText(mixed $value, Model $record, Closure $default): ?string
    {
        return $this->formatter ? ($this->formatter)($value, $record) : $default();
    }
}
