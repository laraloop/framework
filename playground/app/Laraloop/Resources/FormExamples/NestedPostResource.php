<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\FormExamples;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\Resources\Posts\PostResource;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Section;

/** Temporary Form composition example for UI review; uses the existing Post data. */
class NestedPostResource extends PostResource
{
    protected static string $key = 'app:resource:form-nested';

    protected static string $slug = 'form-nested';

    public function label(): string
    {
        return __('Form POC · Nested layouts');
    }

    public function createForm(FormContext $context): Form
    {
        return Form::make()->schema([
            FormLayout::make()->direction('vertical')->schema([
                $this->titleField()->description(__('The public title.'))->labelTooltip(__('Keep it concise.')),
                FormLayout::make()->direction('horizontal')->schema([
                    Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->description(__('Choose the publication status.'))->rules(['required']),
                    Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                ]),
                Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.')),
            ]),
        ]);
    }

    public function editForm(FormContext $context): Form
    {
        return Form::make()->actions([ViewAction::make()->icon('laraloop:view')->iconButton(), PostActions::publish()->primary()])->schema([
            Section::make('publication')->label(__('Post'))->description(__('Nested layouts inside a Section.'))->schema([
                FormLayout::make()->direction('vertical')->schema([
                    $this->titleField()->description(__('The public title.'))->labelTooltip(__('Keep it concise.')),
                    FormLayout::make()->direction('horizontal')->schema([
                        Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->description(__('Choose the publication status.'))->rules(['required']),
                        Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                    ]),
                    Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.')),
                ]),
            ]),
        ]);
    }
}
