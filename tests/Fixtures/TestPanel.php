<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class TestPanel extends Panel
{
    protected static string $key = 'tests:panel';

    protected static string $path = 'admin';

    public static int $queryCalls = 0;

    public function label(): string
    {
        return app()->getLocale() === 'it' ? 'Amministrazione' : 'Administration';
    }

    public function locale(): string
    {
        return request()->header('X-Locale', 'en');
    }

    public function resources(): array
    {
        $scope = function ($query, $request) {
            self::$queryCalls++;
            $query->where('user_id', $request->user()->id);
        };

        return [RelationResource::make()->query($scope), CommentResource::make()->query(fn ($q) => $q->where('tenant', 1)), CommentResource::make('moderation')->routeSlug('moderated-comments')->query(fn ($q) => $q->where(fn ($nested) => $nested->where('tenant', 1)->orWhere('body', 'common-or')))->indexQuery(fn ($q) => $q->whereRaw('0 = 1')), ActionResource::make()->query($scope), ActionResource::make('published')->routeSlug('action-published')->query($scope)->indexQuery(fn ($query) => $query->where('status', 'published')), RouteResource::make()->routeSlug('route-actions')->query($scope), QueryResource::make()->query($scope)->indexQuery(fn ($query) => $query->orderBy('id', 'desc')), PostResource::make()->query($scope), PostResource::make('published')->routeSlug('published')->query($scope)->indexQuery(fn ($query) => $query->where('status', 'published')), ReplacementResource::make()->routeSlug('replacement')->query($scope)];
    }
}
