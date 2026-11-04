<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Support\PresentationUrl;
use Stringable;

trait PresentsLink
{
    use FormatsText;

    private string|Closure|null $url = null;

    private bool $openInNewTab = false;

    /** @param string|Closure(mixed, Model): ?string $url */
    public function url(string|Closure $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function openInNewTab(bool $enabled = true): static
    {
        $this->openInNewTab = $enabled;

        return $this;
    }

    public function type(): string
    {
        return 'link';
    }

    /** @return array{text: ?string, url: ?string} */
    protected function linkContent(mixed $value, Model $record): array
    {
        $url = $this->url instanceof Closure ? ($this->url)($value, $record) : ($this->url ?? $value);
        $url = PresentationUrl::validate($url, $this->key);
        $text = $this->formattedText($value, $record, function () use ($value): ?string {
            if ($value === null) {
                return null;
            }
            if (! is_scalar($value) && ! $value instanceof Stringable) {
                throw new InvalidArgumentException("Link [{$this->key}] requires scalar text or formatUsing().");
            }

            return (string) $value;
        });

        return compact('text', 'url');
    }

    /** @return array{openInNewTab: bool} */
    protected function props(): array
    {
        return ['openInNewTab' => $this->openInNewTab];
    }
}
