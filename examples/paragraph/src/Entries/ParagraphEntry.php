<?php

declare(strict_types=1);

namespace LaraloopExamples\Paragraph\Entries;

use Laraloop\Details\Entries\TextEntry;

class ParagraphEntry extends TextEntry
{
    public function type(): string
    {
        return 'laraloop-examples:paragraph';
    }
}
