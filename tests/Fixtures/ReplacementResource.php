<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

class ReplacementResource extends PostResource
{
    protected static string $key = 'tests:replacement';

    public function editForm(FormContext $context): Form
    {
        return Form::make()->fields([Text::make('title')->rules(['required'])]);
    }
}
