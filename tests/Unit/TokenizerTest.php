<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Fields\Tokenizer;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class TokenizerTest extends TestCase
{
    public function test_options_and_exact_ordered_values_in_both_modes(): void
    {
        $field = Tokenizer::make('tags')->options(['0' => 'Same', 'web' => 'Same']);
        $this->assertSame('tokenizer', $field->type());
        $this->assertSame(['options' => [['value' => '0', 'label' => 'Same'], ['value' => 'web', 'label' => 'Same']], 'hasCreate' => false], $field->toData()->props);
        $this->assertSame([], $field->prepareValue(null));
        foreach ([false, true] as $create) {
            $field->hasCreate($create);
            $form = Form::make()->schema([$field]);
            $context = new FormContext('action');
            $valid = [[], ['web', '0']];
            if ($create) {
                $valid[] = ['new', 'New', ' new ', 'a,b', '01', '1'];
            }
            foreach ($valid as $value) {
                $this->assertSame($value, $field->prepareValue($value));
                $this->assertSame(['tags' => $value], $form->validate($context, ['tags' => $value]));
            }
            $invalid = ['web', false, ['key' => 'web'], [1 => 'web'], [0], [true], [['web']], [new \stdClass], ['web', 'web'], [''], ['  '], ["\u{00a0}\u{2003}"], ["\t\n"]];
            if (! $create) {
                $invalid[] = ['unknown'];
            }
            foreach ($invalid as $value) {
                try {
                    $field->prepareValue($value);
                    $this->fail('Invalid stored value accepted');
                } catch (InvalidArgumentException $error) {
                    $this->assertStringContainsString('tags', $error->getMessage());
                }
                $this->assertInvalid($form, $context, $value);
            }
            $this->assertInvalid($form, $context, null);
            $field->rules(['required', 'min:2', 'max:2']);
            foreach ([[], ['web'], ['web', '0', 'new']] as $value) {
                $this->assertInvalid($form, $context, $value);
            }
            $this->assertSame(['tags' => ['web', '0']], $form->validate($context, ['tags' => ['web', '0']]));
            $field->rules(['nullable']);
            $this->assertSame(['tags' => null], $form->validate($context, ['tags' => null]));
            $field->rules([]);
        }
    }

    #[DataProvider('emptyScalarInputs')]
    public function test_empty_scalars_are_rejected_before_fill_without_middleware(bool $create, bool $nullable, string $value): void
    {
        $record = new Post;
        $record->mergeCasts(['tags' => 'array']);
        $record->tags = ['web', '0'];
        $context = new FormContext('edit', $record);
        $field = Tokenizer::make('tags')->options(['web' => 'Web', '0' => 'Zero'])->hasCreate($create)->rules($nullable ? ['nullable'] : []);
        $form = Form::make()->schema([$field]);

        try {
            $form->fill($context, $form->validate($context, ['tags' => $value]));
            $this->fail('An empty scalar reached fill instead of failing validation.');
        } catch (ValidationException $error) {
            $this->assertSame(['tags'], array_keys($error->errors()));
            $this->assertNotEmpty($error->errors()['tags'][0]);
        }

        $this->assertSame(['web', '0'], $record->tags);
        $this->assertSame(['web', '0'], $form->toData($context)->values['tags']);
    }

    /** @return iterable<string, array{bool, bool, string}> */
    public static function emptyScalarInputs(): iterable
    {
        foreach (self::modes() as $mode => [$create, $nullable]) {
            foreach (['empty' => '', 'spaces' => '   ', 'whitespace' => "\t\n"] as $name => $value) {
                yield "{$mode}, {$name}" => [$create, $nullable, $value];
            }
        }
    }

    #[DataProvider('modes')]
    public function test_missing_null_clear_and_valid_lists_keep_their_meaning(bool $create, bool $nullable): void
    {
        $record = new Post;
        $record->mergeCasts(['tags' => 'array']);
        $record->tags = ['web'];
        $context = new FormContext('edit', $record);
        $field = Tokenizer::make('tags')->options(['web' => 'Web', '0' => 'Zero'])->hasCreate($create)->rules($nullable ? ['nullable'] : []);
        $form = Form::make()->schema([$field]);

        $validated = $form->validate($context, []);
        $this->assertSame([], $validated);
        $form->fill($context, $validated);
        $this->assertSame(['web'], $form->toData($context)->values['tags']);

        $value = $create ? ['new', 'New', ' new ', '0'] : ['web', '0'];
        $validated = $form->validate($context, ['tags' => $value]);
        $this->assertSame(['tags' => $value], $validated);
        $form->fill($context, $validated);
        $this->assertSame($value, $record->tags);
        $this->assertSame($value, $form->toData($context)->values['tags']);

        if ($nullable) {
            $validated = $form->validate($context, ['tags' => null]);
            $this->assertSame(['tags' => null], $validated);
            $form->fill($context, $validated);
            $this->assertNull($record->tags);
            $this->assertSame([], $form->toData($context)->values['tags']);
        } else {
            $this->assertInvalid($form, $context, null);
            $this->assertSame($value, $record->tags);
        }

        $validated = $form->validate($context, ['tags' => []]);
        $this->assertSame(['tags' => []], $validated);
        $form->fill($context, $validated);
        $this->assertSame([], $record->tags);
        $this->assertSame([], $form->toData($context)->values['tags']);

        $field->rules(['required']);
        $this->assertInvalid($form, $context, []);
        $this->expectException(ValidationException::class);
        $form->validate($context, []);
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function modes(): iterable
    {
        yield 'closed' => [false, false];
        yield 'closed, nullable' => [false, true];
        yield 'free' => [true, false];
        yield 'free, nullable' => [true, true];
    }

    private function assertInvalid(Form $form, FormContext $context, mixed $value): void
    {
        try {
            $form->validate($context, ['tags' => $value]);
            $this->fail('Invalid request accepted');
        } catch (ValidationException $error) {
            $this->assertSame(['tags'], array_keys($error->errors()));
            $this->assertNotEmpty($error->errors()['tags'][0]);
        }
    }
}
