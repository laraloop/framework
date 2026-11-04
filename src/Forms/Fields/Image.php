<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Illuminate\Validation\Rule;
use InvalidArgumentException;

class Image extends File
{
    protected array $acceptedFileTypes = ['image/jpeg', 'image/png', 'image/webp'];

    /** @var array<string, int> */
    private array $dimensions = [];

    public function type(): string
    {
        return 'image';
    }

    public function acceptedFileTypes(array $types): static
    {
        parent::acceptedFileTypes($types);
        if (array_diff($this->acceptedFileTypes, ['image/jpeg', 'image/png', 'image/webp']) !== []) {
            throw new InvalidArgumentException('Image accepts only JPEG, PNG and WebP.');
        }

        return $this;
    }

    public function dimensions(?int $minWidth = null, ?int $minHeight = null, ?int $maxWidth = null, ?int $maxHeight = null): static
    {
        foreach ([$minWidth, $minHeight, $maxWidth, $maxHeight] as $value) {
            if ($value !== null && $value <= 0) {
                throw new InvalidArgumentException('Image dimensions must be positive pixels.');
            }
        }
        if (($minWidth !== null && $maxWidth !== null && $minWidth > $maxWidth) || ($minHeight !== null && $maxHeight !== null && $minHeight > $maxHeight)) {
            throw new InvalidArgumentException('Image minimum dimensions cannot exceed maximum dimensions.');
        }
        $this->dimensions = array_filter(['min_width' => $minWidth, 'min_height' => $minHeight, 'max_width' => $maxWidth, 'max_height' => $maxHeight], fn ($value) => $value !== null);

        return $this;
    }

    protected function uploadRules(): array
    {
        return ['file', 'image', Rule::dimensions($this->dimensions)];
    }
}
