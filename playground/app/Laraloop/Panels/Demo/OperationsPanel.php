<?php

declare(strict_types=1);

namespace App\Laraloop\Panels\Demo;

use App\Laraloop\Resources\Operations\OperationsPostResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class OperationsPanel extends AuthenticationPanel
{
    protected static string $key = 'app:panel:operations';

    protected static string $path = 'operations-demo';

    protected static bool $databaseNotifications = true;

    protected static bool $passwordReset = false;

    public function label(): string
    {
        return 'Operations demo';
    }

    public function locale(): string
    {
        return 'en';
    }

    public function resources(): array
    {
        return [OperationsPostResource::make()->query(fn (Builder $query, Request $request) => $query->where('user_id', $request->user()?->getAuthIdentifier()))];
    }
}
