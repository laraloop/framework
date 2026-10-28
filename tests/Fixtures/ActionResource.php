<?php

namespace Laraloop\Tests\Fixtures;

use Closure;
use Laraloop\Details\Detail;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tables\Table;

class ActionResource extends QueryResource
{
    protected static string $key = 'tests:actions';

    protected static string $slug = 'actions';

    public static array $standalone = [];

    public static array $rows = [];

    public static array $bulk = [];

    public static array $detail = [];

    public static array $edit = [];

    public static ?Closure $editFactory = null;

    public function table(): Table
    {
        return parent::table()->standaloneActions(self::$standalone)->rowActions(self::$rows)->bulkActions(self::$bulk);
    }

    public function detail(): Detail
    {
        return parent::detail()->actions(self::$detail);
    }

    public function editForm(FormContext $context): Form
    {
        return self::$editFactory !== null ? (self::$editFactory)($context) : parent::editForm($context)->actions(self::$edit);
    }
}
