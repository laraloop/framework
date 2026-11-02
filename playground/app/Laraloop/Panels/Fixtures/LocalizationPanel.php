<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Fixtures;

use App\Laraloop\Panels\Demo\AdminPanel;
use App\Laraloop\PlaygroundPanels;
use App\Laraloop\Resources\DetailExamples\DialogPostResource as DetailDialogPostResource;
use App\Laraloop\Resources\DetailExamples\PanelPostResource;
use App\Laraloop\Resources\FormExamples\DialogCommentResource;
use App\Laraloop\Resources\FormExamples\DialogPostResource;
use App\Laraloop\Resources\Notes\NoteResource;
use App\Laraloop\Resources\Posts\ExtendedPostResource;
use App\Laraloop\Resources\Posts\PostResource;
use App\Laraloop\Resources\Posts\PrimitivePostResource;
use App\Laraloop\Resources\Relations\AttachmentResource;
use App\Laraloop\Resources\Relations\CommentResource;
use App\Laraloop\Resources\Relations\RelatedTablesPostResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Uses the existing resources and fixtures in an Italian presentation context. */
class LocalizationPanel extends AdminPanel
{
    public function switchablePanels(): array
    {
        return [AdminPanel::class, ...PlaygroundPanels::fixtures()];
    }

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

    public function navigation(): array
    {
        return [];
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
