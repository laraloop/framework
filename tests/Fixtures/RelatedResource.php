<?php

namespace Laraloop\Tests\Fixtures;

use Closure;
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

    public static ?array $detail = null;

    public static ?array $edit = null;

    public static ?Closure $editFactory = null;

    public static ?Closure $beforeSaving = null;

    public static ?Closure $afterSaving = null;

    public function beforeSave(FormContext $context): void
    {
        if (self::$beforeSaving !== null) {
            (self::$beforeSaving)($context);
        }
    }

    public function afterSave(FormContext $context): void
    {
        if (self::$afterSaving !== null) {
            (self::$afterSaving)($context);
        }
    }

    public function table(): Table
    {
        return parent::table()->standaloneActions(self::$standalone ?? [CreateAction::make()])->rowActions(self::$rows ?? [ViewAction::make(), EditAction::make()])->bulkActions(self::$bulk);
    }

    public function detail(): Detail
    {
        return parent::detail()->actions(self::$detail ?? [EditAction::make()]);
    }

    public function editForm(FormContext $context): Form
    {
        return self::$editFactory !== null ? (self::$editFactory)($context)
            : (clone parent::editForm($context))->actions(self::$edit ?? [ViewAction::make()]);
    }
}
