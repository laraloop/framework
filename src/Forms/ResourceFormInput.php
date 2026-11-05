<?php

declare(strict_types=1);

namespace Laraloop\Forms;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** @internal Resource multipart array metadata, independent of file changes. */
final class ResourceFormInput
{
    /** @var list<string> */
    private array $names;

    public function __construct(Form $form, FormContext $context)
    {
        $this->names = array_map(fn ($field) => $field->name, $form->fields($context));
        self::assertNamesAvailable($this->names);
    }

    /** @param list<string> $names */
    public static function assertNamesAvailable(array $names): void
    {
        if (in_array('_laraloop_empty_arrays', $names, true)) {
            throw new InvalidArgumentException('_laraloop_empty_arrays is reserved in Resource forms.');
        }
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function normalize(array $input): array
    {
        if (array_key_exists('_laraloop_empty_arrays', $input)) {
            $empty = $input['_laraloop_empty_arrays'];
            if (! is_array($empty) || ! array_is_list($empty)) {
                throw ValidationException::withMessages(['_laraloop_empty_arrays' => __('laraloop::messages.invalid_file_change')]);
            }
            $seen = [];
            foreach ($empty as $name) {
                if (! is_string($name) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name) || ! in_array($name, $this->names, true) || isset($seen[$name]) || array_key_exists($name, $input)) {
                    throw ValidationException::withMessages(['_laraloop_empty_arrays' => __('laraloop::messages.invalid_file_change')]);
                }
                $seen[$name] = true;
                $input[$name] = [];
            }
            unset($input['_laraloop_empty_arrays']);
        }

        return $input;
    }
}
