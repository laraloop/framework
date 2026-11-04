<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;

class HorizontalFileAttachmentResource extends FileAttachmentResource
{
    protected static string $key = 'app:resource:horizontal-file-attachments';

    protected static string $slug = 'horizontal-file-attachments';

    public function label(): string
    {
        return 'Files — horizontal labels';
    }

    public function form(FormContext $context): Form
    {
        $fields = [];
        foreach (parent::form($context)->fields($context) as $field) {
            $fields[$field->name] = $field;
        }

        return Form::make()->schema([
            FormLayout::make()->direction('horizontal-labels')->schema([
                $fields['document'], $fields['cover'], $fields['name'], $fields['post'], $fields['tags'],
            ]),
        ]);
    }
}
