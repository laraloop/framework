<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

final class Operator
{
    public const CONTAINS = 'contains';

    public const BEFORE = 'before';

    public const AFTER = 'after';

    public const IS = 'is';

    public const IS_NOT = 'is_not';

    public const IS_ONE_OF = 'is_one_of';

    public const IS_NOT_ONE_OF = 'is_not_one_of';

    public const BETWEEN = 'between';

    public const NOT_BETWEEN = 'not_between';

    public const IS_NULL = 'is_null';

    public const IS_NOT_NULL = 'is_not_null';
}
