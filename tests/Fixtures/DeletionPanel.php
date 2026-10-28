<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class DeletionPanel extends Panel
{
    protected static string $key = 'tests:deletion';

    protected static string $path = 'deletion';

    public function label(): string
    {
        return 'Deletion';
    }

    public function resources(): array
    {
        $scope = fn ($q, $r) => $q->where('user_id', $r->user()->id)->withoutGlobalScope('retired')->with('comments')->withCount('comments');

        return [DeletionResource::make()->query($scope)->indexQuery(fn ($q) => $q->where('status', '!=', 'hidden')),
            DeletionResource::make('inclusive')->routeSlug('inclusive')->query(function ($q, $r) use ($scope) {
                $scope($q, $r);
                $q->withTrashed();
            }),
            CommentResource::make()->query(fn ($q) => $q->where('tenant', 1))];
    }
}
