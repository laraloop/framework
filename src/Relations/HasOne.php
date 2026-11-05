<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Details\Detail;
use Laraloop\Resources\ResourceConfiguration;

final class HasOne extends Related
{
    /** @var (Closure(Detail): Detail)|null */
    private ?Closure $detailCallback = null;

    private ?CreateAction $create = null;

    /** @param Closure(Detail): Detail $callback */
    public function detail(Closure $callback): static
    {
        $this->detailCallback = $callback;

        return $this;
    }

    public function detailDefinition(ResourceConfiguration $config): Detail
    {
        $detail = clone $config->resource->detail();

        return $this->detailCallback === null ? $detail : ($this->detailCallback)($detail);
    }

    public function createAction(CreateAction $action): static
    {
        $this->create = $action;

        return $this;
    }

    /** @internal
     * @return array<string, Action> */
    public function getCreateActions(?Model $model = null): array
    {
        return Action::definitions($this->create === null ? [] : [$this->create], 'HasOne.createAction', $model);
    }
}
