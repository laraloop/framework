<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Support\PresentationUrl;

trait PresentsImage
{
    private string|Closure|null $src = null;

    private string|Closure $alt = '';

    private int $imageWidth = 96;

    private int|float $ratio = 1;

    private string $fit = 'cover';

    /** @param string|Closure(mixed, Model): ?string $src */
    public function src(string|Closure $src): static
    {
        $this->src = $src;

        return $this;
    }

    /** @param string|Closure(mixed, Model): string $alt */
    public function alt(string|Closure $alt): static
    {
        $this->alt = $alt;

        return $this;
    }

    public function imageWidth(int $pixels): static
    {
        if ($pixels <= 0) {
            throw new InvalidArgumentException("Image [{$this->key}] width must be positive.");
        }
        $this->imageWidth = $pixels;

        return $this;
    }

    public function ratio(int|float $ratio): static
    {
        if (! is_finite((float) $ratio) || $ratio <= 0) {
            throw new InvalidArgumentException("Image [{$this->key}] ratio must be finite and positive.");
        }
        $this->ratio = $ratio;

        return $this;
    }

    public function fit(string $fit): static
    {
        if (! in_array($fit, ['cover', 'contain', 'center'], true)) {
            throw new InvalidArgumentException("Image [{$this->key}] fit must be cover, contain or center.");
        }
        $this->fit = $fit;

        return $this;
    }

    public function type(): string
    {
        return 'image';
    }

    /** @return array{src: ?string, alt: string} */
    protected function imageContent(mixed $value, Model $record): array
    {
        $src = $this->src instanceof Closure ? ($this->src)($value, $record) : ($this->src ?? $value);
        $src = PresentationUrl::validate($src, $this->key);
        $alt = $this->alt instanceof Closure ? ($this->alt)($value, $record) : $this->alt;
        if (! is_string($alt)) {
            throw new InvalidArgumentException("Image [{$this->key}] alt must be text.");
        }

        return compact('src', 'alt');
    }

    /** @return array{imageWidth: int, ratio: int|float, fit: string} */
    protected function props(): array
    {
        return ['imageWidth' => $this->imageWidth, 'ratio' => $this->ratio, 'fit' => $this->fit];
    }
}
