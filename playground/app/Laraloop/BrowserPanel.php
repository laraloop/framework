<?php

declare(strict_types=1);

namespace App\Laraloop;

/** Second real Panel registered only by the isolated browser fixture. */
class BrowserPanel extends AdminPanel
{
    protected static string $key = 'app:panel:browser';

    protected static string $path = '_browser/panel';

    public function resources(): array
    {
        $scope = fn ($query, $request) => $query->where('user_id', $request->user()?->getAuthIdentifier());

        return [
            ...parent::resources(),
            RelatedPostResource::make()->query($scope),
            CommentResource::make('moderation')->query($scope)->indexQuery(fn ($query) => $query->where('approved', false)),
            AttachmentResource::make()->query($scope),
        ];
    }

    public function label(): string
    {
        return 'Browser fixture Panel';
    }
}
