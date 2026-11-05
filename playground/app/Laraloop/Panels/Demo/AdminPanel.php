<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use App\Laraloop\PlaygroundPanels;
use App\Laraloop\Resources\DetailExamples\DialogPostResource as DetailDialogPostResource;
use App\Laraloop\Resources\DetailExamples\PanelPostResource;
use App\Laraloop\Resources\FormExamples\DialogCommentResource;
use App\Laraloop\Resources\FormExamples\DialogPostResource;
use App\Laraloop\Resources\FormExamples\GridPostResource;
use App\Laraloop\Resources\FormExamples\HorizontalLabelsPostResource;
use App\Laraloop\Resources\FormExamples\HorizontalPostResource;
use App\Laraloop\Resources\FormExamples\MixedPostResource;
use App\Laraloop\Resources\FormExamples\NestedPostResource;
use App\Laraloop\Resources\FormExamples\SectionPostResource;
use App\Laraloop\Resources\FormExamples\VerticalPostResource;
use App\Laraloop\Resources\Notes\NoteResource;
use App\Laraloop\Resources\Posts\ExtendedPostResource;
use App\Laraloop\Resources\Posts\PostResource;
use App\Laraloop\Resources\Posts\PresentationPostResource;
use App\Laraloop\Resources\Posts\PrimitivePostResource;
use App\Laraloop\Resources\Relations\AttachmentResource;
use App\Laraloop\Resources\Relations\CommentResource;
use App\Laraloop\Resources\Relations\FileAttachmentResource;
use App\Laraloop\Resources\Relations\FilePostResource;
use App\Laraloop\Resources\Relations\HorizontalFileAttachmentResource;
use App\Laraloop\Resources\Relations\ProfileResource;
use App\Laraloop\Resources\Relations\RelatedPostResource;
use App\Laraloop\Resources\Relations\RelatedTablesPostResource;
use App\Laraloop\Resources\Relations\RelationPostResource;
use App\Laraloop\Resources\Relations\TagResource;
use App\Laraloop\Resources\Relations\UserResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laraloop\Navigation\NavigationItem;
use Laraloop\Navigation\NavigationSection;
use Laraloop\Panels\Panel;

class AdminPanel extends Panel
{
    protected static string $key = 'app:panel:admin';

    protected static string $path = 'admin';

    public function logoutUrl(): ?string
    {
        return route('logout');
    }

    public function switchablePanels(): array
    {
        return PlaygroundPanels::demos();
    }

    public function label(): string
    {
        return 'Laraloop Playground';
    }

    public function homeUrl(): string
    {
        return url('/'.$this->path().'/posts');
    }

    public function navigation(): array
    {
        return [
            NavigationSection::make('content')->label('Content')->items([
                NavigationItem::resource(PostResource::class),
                NavigationItem::resource(ExtendedPostResource::class),
                NavigationItem::resource(PrimitivePostResource::class),
                NavigationItem::resource(PresentationPostResource::class),
                NavigationItem::resource(NoteResource::class),
            ]),
            NavigationSection::make('relations')->label('Relations')->items([
                NavigationItem::resource(RelationPostResource::class),
                NavigationItem::resource(TagResource::class),
                NavigationItem::resource(UserResource::class),
                NavigationItem::resource(ProfileResource::class),
                NavigationItem::resource(RelatedPostResource::class),
                NavigationItem::resource(RelatedTablesPostResource::class),
                NavigationItem::resource(CommentResource::class, 'moderation'),
                NavigationItem::resource(AttachmentResource::class),
                NavigationItem::resource(DialogCommentResource::class),
            ]),
            NavigationSection::make('files')->label('Files and images')->items([
                NavigationItem::resource(FileAttachmentResource::class),
                NavigationItem::resource(HorizontalFileAttachmentResource::class),
                NavigationItem::resource(FilePostResource::class),
            ]),
            NavigationSection::make('forms')->label('Form layouts')->items([
                NavigationItem::resource(DialogPostResource::class),
                NavigationItem::resource(SectionPostResource::class),
                NavigationItem::resource(VerticalPostResource::class),
                NavigationItem::resource(HorizontalPostResource::class),
                NavigationItem::resource(HorizontalLabelsPostResource::class),
                NavigationItem::resource(NestedPostResource::class),
                NavigationItem::resource(GridPostResource::class),
                NavigationItem::resource(MixedPostResource::class),
            ]),
            NavigationSection::make('details')->label('Detail presentation')->items([
                NavigationItem::resource(DetailDialogPostResource::class),
                NavigationItem::resource(PanelPostResource::class),
            ]),
        ];
    }

    public function resources(): array
    {
        $scope = fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier());

        return [RelationPostResource::make()->query($scope),
            TagResource::make()->query($scope),
            UserResource::make()->query(fn ($query) => $query->where('can_access_panel', true)),
            ProfileResource::make()->query(fn ($query) => $query->whereHas('user', fn ($author) => $author->where('can_access_panel', true))),
            PresentationPostResource::make()->query($scope), PrimitivePostResource::make()->query($scope), PostResource::make()->query($scope), ExtendedPostResource::make()->query($scope),
            RelatedPostResource::make()->query($scope),
            RelatedTablesPostResource::make()->query($scope),
            NoteResource::make()->query($scope),
            CommentResource::make('moderation')->query($scope)->indexQuery(fn ($query) => $query->where('approved', false)),
            AttachmentResource::make()->query($scope),
            FileAttachmentResource::make()->query(fn ($query, $request) => $scope($query, $request)->where('media_type', 'upload-demo')),
            HorizontalFileAttachmentResource::make()->query(fn ($query, $request) => $scope($query, $request)->where('media_type', 'upload-demo')),
            FilePostResource::make()->query($scope),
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
