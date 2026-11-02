<?php

declare(strict_types=1);

namespace Laraloop\Actions;

/** @internal A public refusal, independent of its HTTP or Operation presentation. */
final class ActionRejected extends \RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(string $message, public readonly int $status, public readonly ?string $origin = null, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
