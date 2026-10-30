<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\DetailExamples\DialogPostResource as DetailDialogPostResource;
use App\Laraloop\DetailExamples\PanelPostResource;
use App\Laraloop\FormExamples\DialogCommentResource;
use App\Laraloop\FormExamples\DialogPostResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Uses the existing resources and fixtures in an Italian presentation context. */
class LocalizationPanel extends AdminPanel
{
    protected static string $key = 'app:panel:localization';

    protected static string $path = 'localization';

    public function locale(): string
    {
        return 'it';
    }

    public function label(): string
    {
        return 'Laraloop · Italiano';
    }

    public function resources(): array
    {
        $scope = fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier());

        return [PrimitivePostResource::make()->query($scope), PostResource::make()->query($scope), ExtendedPostResource::make()->query($scope),
            RelatedTablesPostResource::make()->query($scope), NoteResource::make()->query($scope),
            CommentResource::make('moderation')->query($scope)->indexQuery(fn ($query) => $query->where('approved', false)),
            AttachmentResource::make()->query($scope), DialogPostResource::make()->query($scope),
            DetailDialogPostResource::make()->query($scope), PanelPostResource::make()->query($scope),
            DialogCommentResource::make()->query($scope)];
    }
}
