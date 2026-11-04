<?php

declare(strict_types=1);

namespace Laraloop\Uploads;

use InvalidArgumentException;

/** @internal A reference read from the record or produced by a validated upload, never client input. */
final readonly class FileReference
{
    public function __construct(public string $disk, public string $path, public string $originalName, public ?int $size = null, public ?string $mimeType = null, public ?string $extension = null)
    {
        self::assertPath($path);
        if ($disk === '' || ($size !== null && $size < 0)) {
            throw new InvalidArgumentException('Invalid stored file metadata.');
        }
    }

    public static function assertPath(string $path): void
    {
        if ($path === '' || preg_match('/[\x00-\x1f\x7f\\\\:]/', $path) || str_starts_with($path, '/') || array_intersect(explode('/', $path), ['', '.', '..']) !== []) {
            throw new InvalidArgumentException('Files require a relative storage path without traversal.');
        }
    }

    public static function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1f\x7f]/u', '', $name) ?? '';

        return in_array($name, ['', '.', '..'], true) ? 'file' : $name;
    }

    public static function read(string $disk, mixed $value, bool $json = false, mixed $name = null, mixed $size = null): ?self
    {
        if ($value === null) {
            return null;
        }
        if ($json) {
            if (! is_array($value) || count($value) !== 5 || ! isset($value['path'], $value['originalName'], $value['size'], $value['mimeType'], $value['extension']) || ! is_string($value['path']) || ! is_string($value['originalName']) || ! is_int($value['size']) || ! is_string($value['mimeType']) || ! is_string($value['extension'])) {
                throw new InvalidArgumentException('A stored JSON file requires path, originalName, size, mimeType and extension.');
            }

            return new self($disk, $value['path'], self::safeName($value['originalName']), $value['size'], $value['mimeType'], $value['extension']);
        }
        if (! is_string($value) || ($name !== null && ! is_string($name)) || ($size !== null && ! is_int($size))) {
            throw new InvalidArgumentException('A stored file requires a path and correctly typed metadata.');
        }

        return new self($disk, $value, self::safeName($name ?? basename($value)), $size);
    }

    /** @return array{path:string,originalName:string,size:int,mimeType:string,extension:string} */
    public function toJson(): array
    {
        if ($this->size === null || $this->mimeType === null || $this->extension === null) {
            throw new InvalidArgumentException('JSON file metadata is incomplete.');
        }

        return ['path' => $this->path, 'originalName' => $this->originalName, 'size' => $this->size, 'mimeType' => $this->mimeType, 'extension' => $this->extension];
    }
}
