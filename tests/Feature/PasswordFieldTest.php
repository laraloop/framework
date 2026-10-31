<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Validation\ValidationException;
use Laraloop\Forms\Fields\Password;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\User;
use Laraloop\Tests\TestCase;

class PasswordFieldTest extends TestCase
{
    public function test_password_never_reads_model_attributes_or_serializes_explicit_values(): void
    {
        $user = new class extends User
        {
            public function getAttribute($key)
            {
                throw new \LogicException('No credential read allowed.');
            }
        };
        $field = Password::make('password')->label('Secret')->description('Description')->labelTooltip('Help');
        $context = new FormContext('edit', record: $user);
        $form = Form::make()->schema([$field]);
        $this->assertSame(['password' => ''], $form->toData($context)->values);
        $this->assertSame(['password' => ''], $form->toData($context, ['password' => 'must-not-leak'])->values);
        $data = $field->toData()->toArray();
        $this->assertSame('password', $data['type']);
        $this->assertSame(['autocomplete' => 'new-password', 'description' => 'Description', 'labelTooltip' => 'Help'], (array) $data['props']);
        $this->assertSame('current-password', $field->autocomplete('current-password')->toData()->toArray()['props']->autocomplete);
        $this->assertSame(['password' => 'plain-input'], $form->validate($context, ['password' => 'plain-input']));
        $this->expectException(ValidationException::class);
        $form->validate($context, ['password' => 123]);
    }

    public function test_unsupported_autocomplete_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Password::make('password')->autocomplete('email');
    }
}
