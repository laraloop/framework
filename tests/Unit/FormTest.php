<?php

namespace Laraloop\Tests\Unit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Fields\Textarea;
use Laraloop\Forms\Fields\Tokenizer;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\TestCase;

class FormTest extends TestCase
{
    public function test_tokenizer_reuses_form_preparation_validation_fill_and_participation(): void
    {
        $record = new Post;
        $record->mergeCasts(['tags' => 'array']);
        $field = Tokenizer::make('tags')->hasCreate()->rules(['nullable']);
        $form = Form::make()->schema([$field]);
        foreach (['create', 'edit', 'action'] as $operation) {
            $context = new FormContext($operation, $record);
            $form->fill($context, $form->validate($context, ['tags' => ['0', 'free']]));
            $this->assertSame(['0', 'free'], $form->toData($context)->values['tags']);
            $form->fill($context, $form->validate($context, []));
            $this->assertSame(['0', 'free'], $record->tags);
        }
        $field->onlyOnCreate();
        $context = new FormContext('edit', $record);
        $form->fill($context, $form->validate($context, ['tags' => []]));
        $this->assertSame(['0', 'free'], $record->tags);
        $this->assertSame([], $form->fields($context));
    }

    public function test_textarea_uses_the_common_form_cycle_and_preserves_newlines(): void
    {
        foreach (['create', 'edit', 'action'] as $operation) {
            $record = new Post;
            $context = new FormContext($operation, $record);
            $field = Textarea::make('title')->rows(4)->description('Description')->labelTooltip('Help')->rules(['nullable', 'max:20']);
            $form = Form::make()->schema([$field]);
            $this->assertSame('', $form->toData($context)->values['title']);
            $form->fill($context, $form->validate($context, ['title' => "First\nSecond"]));
            $this->assertSame("First\nSecond", $record->title);
            $this->assertSame(['rows' => 4, 'description' => 'Description', 'labelTooltip' => 'Help'], (array) $field->toData()->toArray()['props']);
            try {
                $form->validate($context, ['title' => str_repeat('x', 21)]);
                $this->fail('Long text accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('title', $e->errors());
            }
            $this->assertCount($operation === 'create' ? 1 : 0, Form::make()->schema([$field->onlyOnCreate()])->fields($context));
        }
        $this->expectException(InvalidArgumentException::class);
        Textarea::make('title')->rows(0);
    }

    public function test_card_collects_fields_and_max_width_is_shared_by_every_form(): void
    {
        $context = new FormContext('edit', new Post);
        $field = Text::make('title')->rules(['required']);
        $form = Form::make()->schema([Card::make()->schema([Grid::make()->schema([$field])])]);
        $this->assertSame([$field], $form->fields($context));
        $this->assertSame(720, $form->toData($context)->toArray()['maxWidth']);
        $this->assertNull($form->maxWidth(null)->toData($context)->maxWidth);
        $this->assertSame(1120, $form->maxWidth(1120)->toData($context)->maxWidth);
        $this->assertSame(['kind' => 'card', 'label' => null, 'description' => null], array_intersect_key($form->toData($context)->schema[0], array_flip(['kind', 'label', 'description'])));
        $form->fill($context, $form->validate($context, ['title' => 'Saved', 'foreign' => 'ignored']));
        $this->assertSame('Saved', $context->record->title);
        $this->assertSame([], Form::make()->schema([Card::make()->schema([Text::make('only')->onlyOnCreate()])])->toData($context)->schema);
        foreach ([0, -1] as $width) {
            try {
                Form::make()->maxWidth($width);
                $this->fail('Invalid width accepted');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('maxWidth', $error->getMessage());
            }
        }
    }

    public function test_actions_are_rejected_outside_edit_even_without_serialization(): void
    {
        $form = Form::make()->actions([Action::make('nested')->action(fn () => null)]);
        foreach ([new FormContext('create', new Post), new FormContext('action')] as $context) {
            foreach (['getActions', 'fields', 'toData', 'validate'] as $method) {
                try {
                    $method === 'validate' ? $form->validate($context, []) : $form->{$method}($context);
                    $this->fail('Accepted nested actions in '.$context->operation);
                } catch (InvalidArgumentException $exception) {
                    $this->assertStringContainsString('Form.actions [nested]', $exception->getMessage());
                }
            }
        }
    }

    public function test_schema_keeps_one_participation_validation_and_fill_cycle(): void
    {
        $local = new class('title') extends Text
        {
            public function type(): string
            {
                return 'test:local';
            }
        };
        $form = Form::make()->schema([
            Tabs::make('post')->schema([
                Tab::make('content')->schema([Section::make('main')->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal')->schema([$local->rules(['required'])])])])]),
                Tab::make('publication')->label('Publication')->schema([Grid::make()->columns(2)->schema([
                    FormLayout::make()->direction('horizontal-labels')->schema([Date::make('published_on')->rules(['nullable'])]),
                    Checkbox::make('is_featured'),
                ])]),
                Tab::make('creation')->schema([Text::make('creation_note')->onlyOnCreate()->rules(['required'])]),
            ]),
            Section::make('edit')->schema([Text::make('edit_note')->onlyOnEdit()->rules(['nullable'])]),
        ]);
        $record = new Post(['title' => 'Old', 'creation_note' => 'Keep', 'published_on' => '2026-10-01', 'is_featured' => true]);
        $context = new FormContext('edit', $record);
        $data = $form->toData($context)->toArray();
        $this->assertArrayNotHasKey('fields', $data);
        $this->assertSame(['content', 'publication'], array_column($data['schema'][0]['schema'], 'key'));
        $this->assertSame('test:local', $data['schema'][0]['schema'][0]['schema'][0]['schema'][0]['schema'][0]['schema'][0]['type']);
        $this->assertSame(['title', 'published_on', 'is_featured', 'edit_note'], array_keys((array) $data['values']));
        $this->assertSame(3, count($form->toData(new FormContext('create', new Post))->schema[0]['schema']));
        $this->assertCount(1, $form->toData(new FormContext('create', new Post))->schema);
        $valid = $form->validate($context, ['title' => 'Saved', 'is_featured' => false, 'published_on' => null, 'creation_note' => 'Attack', 'user_id' => 99]);
        $form->fill($context, $valid);
        $this->assertSame('Saved', $record->title);
        $this->assertFalse($record->is_featured);
        $this->assertNull($record->published_on);
        $this->assertSame('Keep', $record->creation_note);
        $this->assertArrayNotHasKey('user_id', $valid);
        try {
            $form->validate($context, ['title' => '', 'published_on' => 'invalid']);
            $this->fail('Expected validation errors from both tabs.');
        } catch (ValidationException $error) {
            $this->assertSame(['title', 'published_on'], array_keys($error->errors()));
        }
        $this->assertSame([], Form::make()->schema([Section::make('empty')->schema([FormLayout::make()->schema([FormLayout::make()->schema([Text::make('only')->onlyOnCreate()])])])])->toData($context)->schema);
        $empty = Form::make()->toData(new FormContext('create', new Post))->toArray();
        $this->assertIsObject($empty['values']);
    }

    public function test_invalid_layouts_fail_with_a_schema_location_even_for_excluded_fields(): void
    {
        $cases = [
            ['named' => Text::make('title')],
            [Section::make('')->schema([])],
            [Section::make('same'), Tabs::make('same')],
            [Tabs::make('tabs')->schema([Text::make('title')])],
            [Tab::make('orphan')],
            [FormLayout::make()->schema([Grid::make()])],
            [FormLayout::make()->schema([FormLayout::make()->schema([Section::make('invalid')])])],
            [FormLayout::make()->schema([Tabs::make('invalid')])],
            [Text::make('duplicate'), FormLayout::make()->schema([FormLayout::make()->schema([Text::make('duplicate')->onlyOnEdit()])])],
            [Tabs::make('outer')->schema([Tab::make('tab')->schema([Section::make('s')->schema([Tabs::make('inner')])])])],
            [Tabs::make('tabs')->schema([Tab::make('same'), Tab::make('same')])],
            [Tabs::make('tabs')->schema([Tab::make('a')->schema([Text::make('title')->onlyOnCreate()]), Tab::make('b')->schema([Text::make('title')->onlyOnEdit()])])],
            [Card::make()->schema([Tabs::make('nested')])],
            [Grid::make()->schema([Tabs::make('nested')])],
            [Section::make('wrapper')->schema([Tabs::make('nested')])],
            [Tabs::make('first'), Tabs::make('second')],
            [new \stdClass],
        ];
        foreach ($cases as $nodes) {
            try {
                Form::make()->schema($nodes)->toData(new FormContext('create', new Post));
                $this->fail('Expected invalid schema.');
            } catch (InvalidArgumentException $error) {
                $this->assertStringContainsString('Form.schema', $error->getMessage());
            }
        }
        $this->expectExceptionMessage('FormLayout.direction');
        FormLayout::make()->direction('wrap');
    }

    public function test_explicit_parameters_share_preparation_without_reading_or_writing_a_model(): void
    {
        $record = new Post(['title' => 'Persisted', 'is_featured' => true]);
        $form = Form::make()->schema([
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
        $form = Form::make()->schema([$field]);
        $context = new FormContext('edit', new Post(['title' => 'Title']));
        $this->assertSame('custom Title', $form->toData($context)->values['title']);
        $this->assertSame('', $form->toData($context, [])->values['title']);
        $this->expectException(InvalidArgumentException::class);
        new FormContext('edit');
    }

    public function test_field_metadata_preserves_extension_defaults_and_specific_props(): void
    {
        $field = new class('title') extends Text
        {
            protected function props(?FormContext $context = null): array
            {
                return ['description' => 'Extension description', 'labelTooltip' => 'Extension tooltip', 'rows' => 3];
            }
        };
        $this->assertSame(['description' => 'Extension description', 'labelTooltip' => 'Extension tooltip', 'rows' => 3], $field->toData()->props);
        $this->assertSame(['description' => '', 'labelTooltip' => 'Configured tooltip', 'rows' => 3], $field->description('')->labelTooltip('Configured tooltip')->toData()->props);
        $select = Select::make('status')->options(['draft' => 'Draft'])->description('Visibility')->labelTooltip('Choose status')->toData();
        $this->assertSame([['value' => 'draft', 'label' => 'Draft']], $select->props['options']);
        $this->assertSame('Visibility', $select->props['description']);
        $this->assertSame('Choose status', $select->props['labelTooltip']);
        $this->assertSame([], Text::make('plain')->toData()->props);
    }

    public function test_grid_alignment_uses_participating_direct_children_and_explicit_override(): void
    {
        $form = Form::make()->schema([
            Grid::make()->columns(['minWidth' => 220, 'repeat' => 'fit'])->schema([
                Text::make('title'), Section::make('creation')->schema([Text::make('note')->onlyOnCreate()]),
            ]),
            Grid::make()->align('center')->schema([Text::make('status')]),
            Grid::make()->schema([FormLayout::make()->schema([Checkbox::make('is_featured')])]),
        ]);
        $edit = $form->toData(new FormContext('edit', new Post))->schema;
        $this->assertSame(['end', 'center', 'stretch'], array_column($edit, 'align'));
        $this->assertSame(['minWidth' => 220, 'repeat' => 'fit'], $edit[0]['columns']);
        $this->assertSame('stretch', $form->toData(new FormContext('create', new Post))->schema[0]['align']);
    }

    public function test_leaf_collection_validation_and_fill_do_not_serialize_presentation(): void
    {
        $field = new class('title') extends Text
        {
            public int $presentations = 0;

            protected function props(?FormContext $context = null): array
            {
                $this->presentations++;

                return ['operation' => $context?->operation];
            }
        };
        $form = Form::make()->schema([Section::make('main')->schema([$field->label('Title')->rules(['required'])])]);
        $context = new FormContext('edit', new Post);
        $this->assertSame([$field], $form->fields($context));
        $data = $form->validate($context, ['title' => 'Saved']);
        $form->fill($context, $data);
        $this->assertSame(0, $field->presentations);
        $this->assertSame('edit', $form->toData($context)->schema[0]['schema'][0]['props']->operation);
        $this->assertSame(1, $field->presentations);
    }

    public function test_action_error_name_is_reserved(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Form::make()->schema([Tabs::make('command')->schema([Tab::make('params')->schema([Text::make('_action')])])])->toData(new FormContext('action'), []);
    }
}
