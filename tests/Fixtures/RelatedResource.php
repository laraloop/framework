<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Details\Detail;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Table;

class RelatedResource extends LookupResource
{
    public static ?array $standalone = null;

    public static ?array $rows = null;

    public static array $bulk = [];

    public function table(): Table
    {
        return parent::table()->standaloneActions(self::$standalone ?? [CreateAction::make()])->rowActions(self::$rows ?? [ViewAction::make(), EditAction::make()])->bulkActions(self::$bulk);
    }

    public function detail(): Detail
    {
        return parent::detail()->actions([EditAction::make()]);
    }

    public function editForm(FormContext $context): Form
    {
        return (clone parent::editForm($context))->actions([ViewAction::make()]);
    }
}
