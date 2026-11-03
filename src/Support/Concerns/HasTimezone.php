<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Laraloop\Support\DateTimeValue;

/** Explicit timezone configuration shared by date-time surfaces. */
trait HasTimezone
{
    private ?string $timezone = null;

    public function timezone(?string $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    protected function resolvedTimezone(): string
    {
        return DateTimeValue::timezone($this->timezone);
    }
}
