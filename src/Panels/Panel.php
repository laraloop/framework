<?php

declare(strict_types=1);

namespace Laraloop\Panels;

use Laraloop\Resources\ResourceConfiguration;

abstract class Panel
{
    final public function __construct() {}

    protected static string $key;

    protected static string $path;

    protected static string $guard = 'web';

    public static function make(): static
    {
        return new static;
    }

    public function key(): string
    {
        return static::$key;
    }

    public function path(): string
    {
        return trim(static::$path, '/');
    }

    public function guard(): string
    {
        return static::$guard;
    }

    public function locale(): string
    {
        return (string) config('app.locale');
    }

    abstract public function label(): string;

    /** @return list<ResourceConfiguration> */
    abstract public function resources(): array;
}
