<?php

declare(strict_types=1);

namespace App\Laraloop\Fields;

use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\FormContext;

class ParagraphTitle extends Text
{
    public function type(): string
    {
        return 'playground:paragraph-title';
    }

    protected function props(?FormContext $context = null): array
    {
        return ['description' => 'A local extension using the same field contract.'];
    }
}
