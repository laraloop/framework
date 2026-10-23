<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laraloop\Actions\ActionRunner;

final class ActionExecuteController
{
    public function __invoke(Request $request, ActionRunner $runner): RedirectResponse
    {
        return $runner->execute($request);
    }
}
