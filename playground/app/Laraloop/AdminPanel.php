<?php

declare(strict_types=1);

namespace App\Laraloop;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;

class AdminPanel extends Panel
{
    protected static string $key = 'app:panel:admin';

    protected static string $path = 'admin';

    public function label(): string
    {
        return 'Laraloop Playground';
    }

    public function resources(): array
    {
        $scope = fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier());

        return [PostResource::make()->query($scope), ExtendedPostResource::make()->query($scope)];
    }
}
