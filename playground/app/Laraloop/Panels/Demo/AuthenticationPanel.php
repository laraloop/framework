<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use App\Laraloop\PlaygroundPanels;
use App\Laraloop\Resources\Posts\PostResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;

class AuthenticationPanel extends Panel
{
    protected static string $key = 'app:panel:auth';

    protected static string $path = 'auth';

    protected static bool $login = true;

    protected static bool $passwordReset = true;

    public function theme(): string
    {
        return 'laraloop:petrol';
    }

    public function switchablePanels(): array
    {
        return PlaygroundPanels::demos();
    }

    public function label(): string
    {
        return __('demo.authentication_panel');
    }

    public function homeUrl(): string
    {
        return url('/'.$this->path().'/posts');
    }

    public function resources(): array
    {
        return [PostResource::make()->query(fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier()))];
    }
}
