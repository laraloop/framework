<?php

declare(strict_types=1);

namespace App\Laraloop\FormExamples;

use App\Laraloop\Actions\PostActions;
use App\Laraloop\PostResource;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\Checkbox;
use Laraloop\Forms\Fields\Date;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;

/** Temporary Form composition example for UI review; uses the existing Post data. */
class MixedPostResource extends PostResource
{
    protected static string $key = 'app:resource:form-mixed';

    protected static string $slug = 'form-mixed';

    public function label(): string
    {
        return __('Form POC · Mixed layouts');
    }

    public function createForm(FormContext $context): Form
    {
        return Form::make()->schema([
            $this->titleField()->description(__('The public title.'))->labelTooltip(__('Keep it concise.')),
            Grid::make()->columns(['minWidth' => 260, 'max' => 3])->schema([
                Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->description(__('Choose the publication status.'))->rules(['required']),
                Section::make('visibility')->label(__('Visibility'))->schema([
                    Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.')),
                ]),
                FormLayout::make()->direction('vertical')->schema([
                    Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                ]),
            ]),
        ]);
    }

    public function editForm(FormContext $context): Form
    {
        return Form::make()->actions([ViewAction::make()->icon('laraloop:view')->iconButton(), PostActions::publish()->primary()])->schema([
            Section::make('post')->label(__('Post'))->description(__('Tabs inside a Card reuse its surface.'))->schema([
                Tabs::make('post')->schema([Tab::make('content')->label(__('Content'))->schema([
                    $this->titleField()->description(__('The public title.'))->labelTooltip(__('Keep it concise.')),
                ]), Tab::make('publication')->label(__('Publication'))->schema([Grid::make()->columns(['minWidth' => 220, 'max' => 2])->schema([
                    Select::make('status')->label(__('Status'))->options(['draft' => __('Draft'), 'published' => __('Published')])->description(__('Choose the publication status.'))->rules(['required']),
                    Date::make('published_on')->label(__('Published on'))->labelTooltip(__('A date without a time zone.'))->rules(['nullable']),
                    Checkbox::make('is_featured')->label(__('Featured'))->description(__('Promote this post.')),
                ])])]),
            ]),
        ]);
    }
}
