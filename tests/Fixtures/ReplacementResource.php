<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;

class ReplacementResource extends PostResource
{
    protected static string $key = 'tests:replacement';

    public function editForm(FormContext $context): Form
    {
        return Form::make()->schema([FormLayout::make()->schema([FormLayout::make()->direction('horizontal')->schema([Text::make('title')->rules(['required'])])])]);
    }
}
