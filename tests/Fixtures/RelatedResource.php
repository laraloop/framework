<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;

class RelatedResource extends LookupResource
{
    public static ?array $actions = null;

    public function actions(): array
    {
        return self::$actions ?? [CreateAction::make(), ViewAction::make()->onPages('index', 'edit'), EditAction::make()];
    }
}
