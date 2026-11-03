<?php

declare(strict_types=1);

namespace Laraloop\Tables\Filters;

final class Operator
{
    public const CONTAINS = 'contains';

    public const NOT_CONTAINS = 'not_contains';

    public const STARTS_WITH = 'starts_with';

    public const ENDS_WITH = 'ends_with';

    public const GREATER_THAN = 'greater_than';

    public const GREATER_THAN_OR_EQUAL = 'greater_than_or_equal';

    public const LESS_THAN = 'less_than';

    public const LESS_THAN_OR_EQUAL = 'less_than_or_equal';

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
