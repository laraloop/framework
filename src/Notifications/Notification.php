<?php

declare(strict_types=1);

namespace Laraloop\Notifications;

use Inertia\Inertia;

final class Notification
{
    private string $tone = 'info';

    private function __construct(private readonly string $message) {}

    public static function make(string $message): self
    {
        return new self($message);
    }

    public function success(): self
    {
        $this->tone = 'success';

        return $this;
    }

    public function warning(): self
    {
        $this->tone = 'warning';

        return $this;
    }

    public function error(): self
    {
        $this->tone = 'error';

        return $this;
    }

    public function toast(): void
    {
        $this->send('toast');
    }

    public function banner(): void
    {
        $this->send('banner');
    }

    private function send(string $destination): void
    {
        $messages = Inertia::getFlashed()['laraloop'] ?? [];
        $messages[$destination] = ['message' => $this->message, 'tone' => $this->tone];
        Inertia::flash('laraloop', $messages);
    }
}
