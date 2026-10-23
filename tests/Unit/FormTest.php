<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class FormTest extends TestCase
{
    public function test_explicit_parameters_share_preparation_without_reading_or_writing_a_model(): void
    {
        $record = new Post(['title' => 'Persisted', 'is_featured' => true]);
        $form = Form::make()->fields([
            Text::make('title')->rules(['required']), Checkbox::make('is_featured'),
            Date::make('published_on')->rules(['nullable']),
            Select::make('status')->options(['draft' => 'Draft'])->rules(['nullable']),
            Text::make('creation_note')->onlyOnCreate()->rules(['required']),
            Text::make('edit_note')->onlyOnEdit()->rules(['required']),
        ]);
        $context = new FormContext('action');
        $this->assertSame(['title' => '', 'is_featured' => false, 'published_on' => null, 'status' => null], $form->toData($context, [])->values);
        $this->assertSame('', $form->toData(new FormContext('action', $record), [])->values['title']);
        $this->assertSame('2026-10-23', $form->toData($context, ['published_on' => new \DateTimeImmutable('2026-10-23')])->values['published_on']);
        $data = $form->validate($context, ['title' => 'Parameter', 'is_featured' => false, 'published_on' => null, 'status' => 'draft', 'creation_note' => 'ignored', 'user_id' => 99]);
        $this->assertSame(['title' => 'Parameter', 'is_featured' => false, 'published_on' => null, 'status' => 'draft'], $data);
        $this->assertSame('Persisted', $record->title);
        $this->expectException(InvalidArgumentException::class);
        $form->fill($context, $data);
    }

    public function test_crud_resolve_extensions_remain_supported_and_empty_values_override_them(): void
    {
        $field = new class('title') extends Text
        {
            public function resolve(Model $record): string
            {
                return 'custom '.$record->title;
            }
        };
        $form = Form::make()->fields([$field]);
        $context = new FormContext('edit', new Post(['title' => 'Title']));
        $this->assertSame('custom Title', $form->toData($context)->values['title']);
        $this->assertSame('', $form->toData($context, [])->values['title']);
        $this->expectException(InvalidArgumentException::class);
        new FormContext('edit');
    }

    public function test_action_error_name_is_reserved(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Form::make()->fields([Text::make('_action')])->toData(new FormContext('action'), []);
    }
}
