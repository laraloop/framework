<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use InvalidArgumentException;
use Laraloop\Support\DateTimeValue;

trait PresentsTimestamp
{
    private string $format = 'auto';

    private bool $hasTooltip = true;

    private bool $isLive = false;

    private int $autoThreshold = 604800;

    public function format(string $format): static
    {
        if (! in_array($format, ['relative', 'relative_short', 'auto', 'date', 'date_long', 'date_weekday', 'date_time', 'time', 'system_date', 'system_date_time', 'system_time', 'unix_seconds'], true)) {
            throw new InvalidArgumentException("Timestamp [{$this->key}] has an unsupported format.");
        }
        $this->format = $format;

        return $this;
    }

    public function hasTooltip(bool $enabled = true): static
    {
        $this->hasTooltip = $enabled;

        return $this;
    }

    public function isLive(bool $enabled = true): static
    {
        $this->isLive = $enabled;

        return $this;
    }

    public function autoThreshold(int $seconds): static
    {
        if ($seconds < 0) {
            throw new InvalidArgumentException("Timestamp [{$this->key}] threshold must be nonnegative.");
        }
        $this->autoThreshold = $seconds;

        return $this;
    }

    public function type(): string
    {
        return 'timestamp';
    }

    /** @return array{datetime: ?string} */
    protected function timestampContent(mixed $value): array
    {
        return ['datetime' => DateTimeValue::read($value)?->format('Y-m-d\\TH:i:s.vP')];
    }

    /** @return array{format: string, hasTooltip: bool, isLive: bool, autoThreshold: int} */
    protected function props(): array
    {
        return ['format' => $this->format, 'hasTooltip' => $this->hasTooltip, 'isLive' => $this->isLive, 'autoThreshold' => $this->autoThreshold];
    }
}
