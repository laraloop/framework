<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Laraloop\Support\Concerns\ConfiguresRelatedTable;

final class BelongsToMany extends Related
{
    use ConfiguresRelatedTable;
}
