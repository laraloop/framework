<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use InvalidArgumentException;
use Laraloop\Forms\FormContext;

class Textarea extends Text
{
    private int $rows = 3;

    public function type(): string
    {
        return 'textarea';
    }

    public function rows(int $rows): static
    {
        if ($rows <= 0) {
            throw new InvalidArgumentException("Textarea [{$this->name}].rows must be positive.");
        }
        $this->rows = $rows;

        return $this;
    }

    protected function props(?FormContext $context = null): array
    {
        return ['rows' => $this->rows];
    }
}
