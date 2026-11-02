<?php

declare(strict_types=1);

namespace Laraloop\Operations;

use Illuminate\Database\Eloquent\Model;

/** @internal Overall outcome only; invocation data stays in the native queue payload. */
final class Operation extends Model
{
    protected $table = 'laraloop_operations';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['result' => 'array', 'started_at' => 'immutable_datetime', 'finished_at' => 'immutable_datetime'];
    }

    public function start(): bool
    {
        return self::query()->whereKey($this->getKey())->where('status', 'queued')->update(['status' => 'running', 'started_at' => now()]) === 1;
    }

    /** @param array{message:string,tone:string,description:?string} $result */
    public function finish(string $status, array $result): bool
    {
        return self::query()->whereKey($this->getKey())->whereIn('status', ['queued', 'running'])->update(['status' => $status, 'result' => $result, 'finished_at' => now()]) === 1;
    }
}
