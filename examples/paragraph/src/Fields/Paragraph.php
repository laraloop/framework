<?php

declare(strict_types=1);

namespace LaraloopExamples\Paragraph\Fields;

use Laraloop\Forms\Fields\Textarea;

class Paragraph extends Textarea
{
    public function type(): string
    {
        return 'laraloop-examples:paragraph';
    }
}
