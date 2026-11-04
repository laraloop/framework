<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Laraloop\Forms\FormContext;
use Laraloop\Uploads\FileChange;
use Laraloop\Uploads\FileReadContext;
use Laraloop\Uploads\FileReference;
use Laraloop\Uploads\ReadsStoredFile;

class File extends Field implements ReadsStoredFile
{
    private ?string $disk = null;

    private string $directory = 'laraloop/files';

    /** @var list<string> */
    protected array $acceptedFileTypes = [];

    private ?int $maxSize = null;

    private bool $json = false;

    /** @var array<string, string> */
    private array $mappings = [];

    private string $mode = 'input';

    private bool $pruneRemove = false;

    private bool $pruneReplace = false;

    public function type(): string
    {
        return 'file';
    }

    public function supportsFilePurpose(string $purpose): bool
    {
        return $purpose === 'download' || ($purpose === 'preview' && $this instanceof Image);
    }

    public function disk(string $disk): static
    {
        if (trim($disk) === '') {
            throw new InvalidArgumentException('File disk must be explicit.');
        }
        $this->disk = $disk;

        return $this;
    }

    public function directory(string $directory): static
    {
        FileReference::assertPath($directory);
        $this->directory = $directory;

        return $this;
    }

    /** @param array<mixed> $types Exact MIME strings in an ordered list. */
    public function acceptedFileTypes(array $types): static
    {
        if ($types === [] || ! array_is_list($types)) {
            throw new InvalidArgumentException('File requires exact MIME types.');
        }
        $accepted = [];
        foreach ($types as $type) {
            if (! is_string($type) || ! preg_match('~^[a-z0-9!#$&^_.+-]+/[a-z0-9!#$&^_.+-]+$~D', $type)) {
                throw new InvalidArgumentException('File requires exact MIME types, without wildcards.');
            }
            $accepted[] = $type;
        }
        $this->acceptedFileTypes = array_values(array_unique($accepted));

        return $this;
    }

    public function maxSize(int $bytes): static
    {
        if ($bytes <= 0) {
            throw new InvalidArgumentException('File maxSize must be positive bytes.');
        }
        $this->maxSize = $bytes;

        return $this;
    }

    private function mapping(string $key, string $attribute): static
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $attribute) || $attribute === $this->name || in_array($attribute, $this->mappings, true) || $this->json) {
            throw new InvalidArgumentException('File metadata mappings must be distinct plain attributes in path mode.');
        }
        $this->mappings[$key] = $attribute;

        return $this;
    }

    public function storeOriginalName(string $attribute): static
    {
        return $this->mapping('originalName', $attribute);
    }

    public function storeSize(string $attribute): static
    {
        return $this->mapping('size', $attribute);
    }

    public function storeExtension(string $attribute): static
    {
        return $this->mapping('extension', $attribute);
    }

    public function storeAsJson(bool $enabled = true): static
    {
        if ($enabled && $this->mappings !== []) {
            throw new InvalidArgumentException('JSON files cannot configure separate metadata mappings.');
        }
        $this->json = $enabled;

        return $this;
    }

    public function mode(string $mode): static
    {
        if (! in_array($mode, ['input', 'dropzone'], true)) {
            throw new InvalidArgumentException('File mode must be input or dropzone.');
        }
        $this->mode = $mode;

        return $this;
    }

    public function pruneAtRemove(bool $enabled = true): static
    {
        $this->pruneRemove = $enabled;

        return $this;
    }

    public function pruneAtReplace(bool $enabled = true): static
    {
        $this->pruneReplace = $enabled;

        return $this;
    }

    /** @internal */
    public function shouldPrune(string $action): bool
    {
        return $action === 'remove' ? $this->pruneRemove : ($action === 'replace' && $this->pruneReplace);
    }

    /** @internal */
    public function getDisk(): string
    {
        return $this->disk ?? throw new InvalidArgumentException('File requires an explicit disk.');
    }

    /** @internal */
    public function getDirectory(): string
    {
        return $this->directory;
    }

    /** @internal
     * @return list<string> */
    public function mappedAttributes(): array
    {
        return array_values($this->mappings);
    }

    public function participates(FormContext $context): bool
    {
        if (! parent::participates($context)) {
            return false;
        }
        if ($context->operation === 'action' || $context->resource === null || $context->panel === null || $context->record === null) {
            throw new InvalidArgumentException('File/Image uploads require a Resource Create/Edit Form.');
        }
        if (! is_array(config('filesystems.disks.'.$this->getDisk())) || $this->acceptedFileTypes === [] || $this->maxSize === null) {
            throw new InvalidArgumentException('File requires a configured disk, acceptedFileTypes and maxSize.');
        }

        return true;
    }

    /** @internal */
    public function reference(Model $record): ?FileReference
    {
        return FileReference::read($this->getDisk(), $record->getAttribute($this->name), $this->json,
            isset($this->mappings['originalName']) ? $record->getAttribute($this->mappings['originalName']) : null,
            isset($this->mappings['size']) ? $record->getAttribute($this->mappings['size']) : null);
    }

    /** @return array{action:string} */
    public function prepareValue(mixed $value): array
    {
        return ['action' => 'keep'];
    }

    /** @return list<mixed> */
    protected function uploadRules(): array
    {
        return ['file'];
    }

    protected function structuralRules(?FormContext $context = null): array
    {
        return ['bail', function (string $attribute, mixed $value, Closure $fail): void {
            if ($value instanceof FileReference) {
                return;
            }
            $validator = Validator::make([$attribute => $value], [$attribute => $this->uploadRules()], [], [$attribute => $this->getLabel()]);
            if ($validator->fails()) {
                $fail($validator->errors()->first($attribute));

                return;
            }
            if (! $value instanceof UploadedFile || ! in_array($value->getMimeType(), $this->acceptedFileTypes, true)) {
                $fail(__('laraloop::messages.file_type', ['attribute' => $this->getLabel()]));
            } elseif ($value->getSize() > $this->maxSize) {
                $fail(__('laraloop::messages.file_size', ['attribute' => $this->getLabel(), 'size' => $this->maxSize]));
            }
        }];
    }

    public function fill(Model $record, mixed $value): void
    {
        if (! $value instanceof FileChange) {
            throw new InvalidArgumentException('File fill requires the Resource upload coordinator.');
        }
        if ($value->keep) {
            return;
        }
        $reference = $value->reference;
        $record->setAttribute($this->name, $this->json ? $reference?->toJson() : $reference?->path);
        foreach ($this->mappings as $key => $attribute) {
            $record->setAttribute($attribute, $reference?->{$key});
        }
    }

    protected function props(?FormContext $context = null): array
    {
        if ($context === null) {
            throw new InvalidArgumentException('File requires a Resource FormContext.');
        }
        $this->participates($context);
        assert($context->record !== null && $context->panel !== null && $context->resource !== null);
        $reference = $this->reference($context->record);
        $current = null;
        if ($reference !== null && $context->record->exists) {
            $read = new FileReadContext($context->panel, $context->resource, 'form', $context->relation);
            $current = ['name' => $reference->originalName, 'size' => $reference->size,
                'downloadUrl' => $read->url($context->record, $this->name, 'download', $reference),
                'previewUrl' => $this instanceof Image ? $read->url($context->record, $this->name, 'preview', $reference) : null];
        }

        return ['acceptedFileTypes' => $this->acceptedFileTypes, 'maxSize' => $this->maxSize, 'mode' => $this->mode, 'currentFile' => $current];
    }
}
