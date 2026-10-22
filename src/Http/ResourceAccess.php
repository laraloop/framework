<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;

final class ResourceAccess
{
    public function __construct(private readonly Gate $gate) {}

    /** @param class-string<Model>|Model $subject */
    public function allows(string $ability, string|Model $subject): bool
    {
        $policy = $this->gate->getPolicyFor($subject);
        if ($policy === null) {
            return false;
        }
        // raw() preserves a missing decision, unlike allows()/inspect().
        $result = $this->gate->raw($ability, $subject);
        if ($result !== null) {
            return $result instanceof Response ? $result->allowed() : (bool) $result;
        }

        return $ability === 'viewAny' && ! method_exists($policy, 'viewAny');
    }

    /** @param class-string<Model>|Model $subject */
    public function authorize(string $ability, string|Model $subject): void
    {
        abort_unless($this->allows($ability, $subject), 403);
    }
}
