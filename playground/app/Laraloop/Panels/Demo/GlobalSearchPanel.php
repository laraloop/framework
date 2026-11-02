<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use App\Laraloop\PlaygroundPanels;
use App\Laraloop\Resources\Posts\PostResource;
use App\Laraloop\Resources\Search\SearchCommentResource;
use App\Laraloop\Resources\Search\SearchPostResource;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Navigation\NavigationItem;
use Laraloop\Navigation\NavigationSection;
use Laraloop\Widgets\Counter;
use Laraloop\Widgets\WidgetContext;

class GlobalSearchPanel extends AuthenticationPanel
{
    protected static string $key = 'app:panel:search';

    protected static string $path = 'search-demo';

    protected static bool $passwordReset = false;

    public function navigation(): array
    {
        return [
            NavigationSection::make('content')->label('Content')->items([
                NavigationItem::resource(SearchPostResource::class),
                NavigationItem::resource(SearchCommentResource::class),
            ]),
            NavigationItem::make('host')->label('Open host')->url('/host'),
        ];
    }

    public function switchablePanels(): array
    {
        return PlaygroundPanels::demos();
    }

    public function label(): string
    {
        return 'Global search demo';
    }

    public function locale(): string
    {
        return 'en';
    }

    public function homeUrl(): string
    {
        return url('/'.$this->path().'/dashboard');
    }

    public function account(): ?Account
    {
        return Account::make();
    }

    public function dashboard(): ?Dashboard
    {
        return Dashboard::make()->schema([Counter::make('posts')->label('My posts')->count(fn (WidgetContext $c) => Post::query()->where('user_id', $c->request->user()?->getAuthIdentifier()))]);
    }

    public function resources(): array
    {
        $mine = fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier());

        return [
            SearchPostResource::make()->query($mine)->indexQuery(fn (Builder $query) => $query->where('status', 'published')),
            SearchCommentResource::make()->query($mine),
            // Ordinary Post remains available for Comment's existing BelongsTo and as a page-only example.
            PostResource::make()->routeSlug('all-posts')->query($mine),
        ];
    }
}
