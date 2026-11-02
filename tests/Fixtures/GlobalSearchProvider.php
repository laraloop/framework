<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laraloop\Accounts\Account;
use Laraloop\Dashboards\Dashboard;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Search\GlobalSearch;

class GlobalSearchProvider extends ServiceProvider
{
    public function boot(PanelRegistry $panels): void
    {
        Gate::policy(SearchPost::class, SearchPolicy::class);
        $panels->register(SearchPanel::make());
        $panels->register(new class extends SearchPanel
        {
            protected static string $key = 'tests:other-search';

            protected static string $path = 'other-search';

            public function resources(): array
            {
                return [SearchResource::make()->query(fn ($q) => $q->where('user_id', 2))];
            }
        });
    }
}

class NoPolicySearchPost extends Model
{
    protected $table = 'posts';
}
class SearchPost extends RoutePost
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::addGlobalScope('hidden', fn (Builder $q) => $q->where('status', '!=', 'hidden'));
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_title', 'title');
    }
}

class SearchPolicy extends PostPolicy
{
    public static array $checked = [];

    public function view(User $user, Post $post): bool
    {
        self::$checked[] = $post->title;

        return parent::view($user, $post) && ! str_starts_with($post->title, 'Denied');
    }
}

class SearchResource extends PostResource
{
    protected static string $model = SearchPost::class;

    public static int $limit = 3;

    public static array $presented = [];

    public static bool $withTrashed = false;

    public function globalSearch(): ?GlobalSearch
    {
        return GlobalSearch::make()->searchable(['title', 'slug'])->limit(self::$limit)->descriptionUsing(function (Model $record): ?string {
            self::$presented[] = $record->title;

            return $record->comments->pluck('body')->implode(',').':'.$record->comments_count;
        });
    }

    public function recordTitle(Model $record): string
    {
        return 'Title: '.$record->title;
    }

    public function icon(): ?string
    {
        return 'app:posts';
    }
}

class NoPolicySearchResource extends SearchResource
{
    protected static string $key = 'tests:no-policy';

    protected static string $model = NoPolicySearchPost::class;
}

class SearchPanel extends TestPanel
{
    protected static string $key = 'tests:search';

    protected static string $path = 'search';

    public function dashboard(): ?Dashboard
    {
        return Dashboard::make();
    }

    public function account(): ?Account
    {
        return Account::make();
    }

    public function resources(): array
    {
        $scope = function ($q, $request) {
            $q->withoutGlobalScope('hidden')->where('user_id', $request->user()->id)->with('comments')->withCount('comments')->orderByDesc('is_featured');
            if (SearchResource::$withTrashed) {
                $q->withTrashed();
            }
        };

        return [
            SearchResource::make()->query($scope)->indexQuery(fn ($q) => $q->where('status', 'published')),
            SearchResource::make('drafts')->routeSlug('drafts')->query(function ($q, $r) use ($scope) {
                $scope($q, $r);
                $q->where('status', 'draft');
            }),
            PostResource::make('page-only')->routeSlug('page-only'),
            NoPolicySearchResource::make()->routeSlug('no-policy'),
        ];
    }
}
