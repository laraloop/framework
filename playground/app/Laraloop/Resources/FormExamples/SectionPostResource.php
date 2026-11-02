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
use Laraloop\Layouts\Section;

/** Temporary Form composition example for UI review; uses the existing Post data. */
class SectionPostResource extends PostResource
{
    protected static string $key = 'app:resource:form-sections';

    protected static string $slug = 'form-sections';

    public function label(): string
    {
        return __('Form POC · Sections');
    }

    public function createForm(FormContext $context): Form
    {
        return Form::make()->schema([
            Section::make('content')->label(__('Content'))->description(__('Public post content.'))->schema([
                $this->titleField()->description(__('The public title.'))->labelTooltip(__('Keep it concise.')),
            ]),
            Section::make('publication')->label(__('Publication'))->schema([
                Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->description(__('Choose the publication status.'))->rules(['required']),
                Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.')),
            ]),
        ]);
    }

    public function editForm(FormContext $context): Form
    {
        return Form::make()->actions([ViewAction::make()->icon('laraloop:view')->iconButton(), PostActions::publish()->primary()])->schema([
            Section::make('content')->label(__('Content'))->description(__('Public post content.'))->schema([
                $this->titleField()->description(__('The public title.'))->labelTooltip(__('Keep it concise.')),
            ]),
            Section::make('publication')->label(__('Publication'))->schema([
                Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->description(__('Choose the publication status.'))->rules(['required']),
                Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.')),
            ]),
        ]);
    }
}
