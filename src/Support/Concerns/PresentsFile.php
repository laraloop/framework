<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Uploads\FileReadContext;
use Laraloop\Uploads\FileReference;

trait PresentsFile
{
    private ?string $disk = null;

    private bool $json = false;

    private ?string $nameAttribute = null;

    private ?string $sizeAttribute = null;

    public function type(): string
    {
        return 'file';
    }

    public function disk(string $disk): static
    {
        if (trim($disk) === '') {
            throw new InvalidArgumentException('File requires a disk.');
        }
        $this->disk = $disk;

        return $this;
    }

    public function fromJson(bool $enabled = true): static
    {
        if ($enabled && ($this->nameAttribute !== null || $this->sizeAttribute !== null)) {
            throw new InvalidArgumentException('JSON file metadata cannot use separate attributes.');
        }
        $this->json = $enabled;

        return $this;
    }

    private function assertMetadataAttribute(string $attribute): void
    {
        if ($this->json || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $attribute)) {
            throw new InvalidArgumentException('File metadata requires plain attributes in path mode.');
        }
    }

    public function originalNameAttribute(string $attribute): static
    {
        $this->assertMetadataAttribute($attribute);
        $this->nameAttribute = $attribute;

        return $this;
    }

    public function sizeAttribute(string $attribute): static
    {
        $this->assertMetadataAttribute($attribute);
        $this->sizeAttribute = $attribute;

        return $this;
    }

    public function requiresFileContext(): bool
    {
        return true;
    }

    public function supportsFilePurpose(string $purpose): bool
    {
        return $purpose === 'download';
    }

    /** @return array<string, mixed> */
    protected function props(): array
    {
        $this->configuredDisk();

        return [];
    }

    private function configuredDisk(): string
    {
        if ($this->disk === null || ! is_array(config('filesystems.disks.'.$this->disk))) {
            throw new InvalidArgumentException('File presentation requires a configured disk.');
        }

        return $this->disk;
    }

    public function reference(Model $record): ?FileReference
    {
        return FileReference::read($this->configuredDisk(), $this->resolveValue($record), $this->json,
            $this->nameAttribute === null ? null : $record->getAttribute($this->nameAttribute),
            $this->sizeAttribute === null ? null : $record->getAttribute($this->sizeAttribute));
    }

    /** @return array{name:string,size:?int,downloadUrl:?string}|null */
    public function contentFor(Model $record, ?FileReadContext $context): ?array
    {
        if ($context === null) {
            throw new InvalidArgumentException('Stored file presentation requires a Resource context.');
        }
        $file = $this->reference($record);

        return $file === null ? null : ['name' => $file->originalName, 'size' => $file->size, 'downloadUrl' => $context->allowed($record) ? $context->url($record, $this->key, 'download', $file) : null];
    }
}
