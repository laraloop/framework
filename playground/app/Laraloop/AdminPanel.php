<?php

declare(strict_types=1);

namespace App\Laraloop;

use App\Laraloop\DetailExamples\DialogPostResource as DetailDialogPostResource;
use App\Laraloop\DetailExamples\PanelPostResource;
use App\Laraloop\FormExamples\DialogCommentResource;
use App\Laraloop\FormExamples\DialogPostResource;
use App\Laraloop\FormExamples\GridPostResource;
use App\Laraloop\FormExamples\HorizontalLabelsPostResource;
use App\Laraloop\FormExamples\HorizontalPostResource;
use App\Laraloop\FormExamples\MixedPostResource;
use App\Laraloop\FormExamples\NestedPostResource;
use App\Laraloop\FormExamples\SectionPostResource;
use App\Laraloop\FormExamples\VerticalPostResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;

class AdminPanel extends Panel
{
    protected static string $key = 'app:panel:admin';

    protected static string $path = 'admin';

    public function logoutUrl(): ?string
    {
        return route('logout');
    }

    public function label(): string
    {
        return 'Laraloop Playground';
    }

    public function resources(): array
    {
        $scope = fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier());

        return [PrimitivePostResource::make()->query($scope), PostResource::make()->query($scope), ExtendedPostResource::make()->query($scope),
            RelatedPostResource::make()->query($scope),
            RelatedTablesPostResource::make()->query($scope),
            NoteResource::make()->query($scope),
            CommentResource::make('moderation')->query($scope)->indexQuery(fn ($query) => $query->where('approved', false)),
            AttachmentResource::make()->query($scope),
            DialogPostResource::make()->query($scope),
            DetailDialogPostResource::make()->query($scope),
            PanelPostResource::make()->query($scope),
            DialogCommentResource::make()->query($scope),
            SectionPostResource::make()->query($scope),
            VerticalPostResource::make()->query($scope),
            HorizontalPostResource::make()->query($scope),
            HorizontalLabelsPostResource::make()->query($scope),
            NestedPostResource::make()->query($scope),
            GridPostResource::make()->query($scope),
            MixedPostResource::make()->query($scope),

        ];
    }
}
