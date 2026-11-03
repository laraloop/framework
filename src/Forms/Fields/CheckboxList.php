<?php

declare(strict_types=1);

namespace Laraloop\Forms\Fields;

class CheckboxList extends MultiSelect
{
    public function type(): string
    {
        return 'checkbox-list';
    }
}
