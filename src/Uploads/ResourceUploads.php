<?php

declare(strict_types=1);

namespace Laraloop\Uploads;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use RuntimeException;
use Throwable;

/** @internal Filesystem effects for one Resource save, not a general Field lifecycle. */
final class ResourceUploads
{
    /** @var array<string, File> */
    private array $fields = [];

    /** @var list<string> */
    private array $names;

    /** @var array<string, array{action:string,previous:?FileReference,expected:?FileReference,applied:bool}> */
    private array $changes = [];

    /** @var list<FileReference> */
    private array $created = [];

    public function __construct(Form $form, private readonly FormContext $context)
    {
        $fields = $form->fields($context);
        $this->names = array_map(fn ($field) => $field->name, $fields);
        if (in_array('_laraloop_empty_arrays', $this->names, true)) {
            throw new InvalidArgumentException('_laraloop_empty_arrays is reserved in Resource forms.');
        }
        $owned = $this->names;
        foreach ($fields as $field) {
            if (! $field instanceof File) {
                continue;
            }
            foreach ($field->mappedAttributes() as $attribute) {
                if (in_array($attribute, $owned, true)) {
                    throw new InvalidArgumentException('File metadata mappings cannot overlap other Field or metadata attributes.');
                }
                $owned[] = $attribute;
            }
            $this->fields[$field->name] = $field;
        }
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function normalize(array $input): array
    {
        if (array_key_exists('_laraloop_empty_arrays', $input)) {
            $empty = $input['_laraloop_empty_arrays'];
            if (! is_array($empty) || ! array_is_list($empty)) {
                $this->invalid('_laraloop_empty_arrays');
            }
            $seen = [];
            foreach ($empty as $name) {
                if (! is_string($name) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name) || ! in_array($name, $this->names, true) || isset($seen[$name]) || array_key_exists($name, $input)) {
                    $this->invalid('_laraloop_empty_arrays');
                }
                $seen[$name] = true;
                $input[$name] = [];
            }
            unset($input['_laraloop_empty_arrays']);
        }
        assert($this->context->record !== null);
        foreach ($this->fields as $name => $field) {
            $draft = array_key_exists($name, $input) ? $input[$name] : ['action' => 'keep'];
            if (! is_array($draft) || ! isset($draft['action']) || ! in_array($draft['action'], ['keep', 'remove', 'replace'], true)) {
                $this->invalid($name);
            }
            $replace = $draft['action'] === 'replace';
            if (count($draft) !== ($replace ? 2 : 1) || ($replace && ! ($draft['file'] ?? null) instanceof UploadedFile)) {
                $this->invalid($name);
            }
            $previous = $field->reference($this->context->record);
            $this->changes[$name] = ['action' => $draft['action'], 'previous' => $previous, 'expected' => null, 'applied' => false];
            $input[$name] = match ($draft['action']) {
                'keep' => $previous, 'remove' => null, 'replace' => $draft['file']
            };
        }

        return $input;
    }

    private function invalid(string $name): never
    {
        throw ValidationException::withMessages([$name => __('laraloop::messages.invalid_file_change')]);
    }

    /** @param array<string, mixed> $validated
     * @return array<string, mixed> */
    public function store(array $validated): array
    {
        foreach ($this->changes as $name => $change) {
            if (! array_key_exists($name, $validated)) {
                continue;
            }
            $field = $this->fields[$name];
            $reference = null;
            if ($change['action'] === 'replace') {
                $file = $validated[$name];
                if (! $file instanceof UploadedFile) {
                    throw new RuntimeException('Missing validated upload.');
                }
                $extension = strtolower($file->guessExtension() ?? 'bin');
                $filename = Str::uuid().'.'.$extension;
                $reference = new FileReference($field->getDisk(), $field->getDirectory().'/'.$filename, FileReference::safeName($file->getClientOriginalName()), $file->getSize(), $file->getMimeType(), $extension);
                // Register the generated path before writing so a partial failed write is also removable.
                $this->created[] = $reference;
                if (Storage::disk($reference->disk)->putFileAs($field->getDirectory(), $file, $filename, ['visibility' => 'private']) === false) {
                    throw new RuntimeException('The file could not be stored.');
                }
            }
            $this->changes[$name]['expected'] = $reference;
            $this->changes[$name]['applied'] = true;
            $validated[$name] = new FileChange($reference, $change['action'] === 'keep');
        }

        return $validated;
    }

    /** Only before save, or after a cancelled save with no SQL write. */
    public function discardNew(): void
    {
        foreach ($this->created as $reference) {
            $this->delete($reference);
        }
        $this->created = [];
    }

    private function delete(FileReference $reference): void
    {
        try {
            if (! Storage::disk($reference->disk)->delete($reference->path)) {
                throw new RuntimeException('File cleanup failed.');
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function prune(): void
    {
        $record = $this->context->record;
        assert($record !== null);
        foreach ($this->changes as $name => $change) {
            $field = $this->fields[$name];
            $previous = $change['previous'];
            if (! $change['applied'] || $previous === null || ! $field->shouldPrune($change['action'])) {
                continue;
            }
            $expected = $change['expected'];
            $cleanup = function () use ($record, $field, $previous, $expected): void {
                try {
                    $fresh = $record->newQueryWithoutScopes()->whereKey($record->getKey())->first();
                    if ($fresh === null) {
                        return;
                    }
                    $actual = $field->reference($fresh);
                    if ($actual?->path === $expected?->path && $actual?->path !== $previous->path) {
                        $this->delete($previous);
                    }
                } catch (Throwable $exception) {
                    report($exception);
                }
            };
            if ($record->getConnection()->transactionLevel() > 0) {
                $record->getConnection()->afterCommit($cleanup);
            } else {
                $cleanup();
            }
        }
    }
}
