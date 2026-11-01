<?php

declare(strict_types=1);

namespace Laraloop\Notifications;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Inertia\Inertia;
use InvalidArgumentException;
use Laraloop\Panels\Panel;

final class Notification
{
    private string $tone = 'info';

    private ?string $description = null;

    private ?string $icon = null;

    private ?string $url = null;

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

    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function url(?string $url): self
    {
        if ($url !== null && (preg_match('/[\\x00-\\x20\\x7f\\\\]/', $url) || ! (str_starts_with($url, '/') && ! str_starts_with($url, '//') || filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('~^https?://~i', $url)))) {
            throw new InvalidArgumentException('Notification URL must be HTTP(S) or an absolute local path.');
        }
        $this->url = $url;

        return $this;
    }

    /** @param class-string<Panel> $panel */
    public function database(Model $recipient, string $panel): void
    {
        if (! $recipient->exists || ! in_array(Notifiable::class, class_uses_recursive($recipient), true)) {
            throw new InvalidArgumentException('Database notifications require a persisted notifiable model.');
        }
        \Illuminate\Support\Facades\Notification::sendNow($recipient, new DatabaseNotification($this->toDatabase($panel)));
    }

    /**
     * Build the native Laravel database channel payload with text already resolved by the caller.
     *
     * @param  class-string<Panel>  $panel
     * @return array{format: string, panel: string, message: string, tone: string, description: ?string, icon: ?string, url: ?string}
     */
    public function toDatabase(string $panel): array
    {
        if (! is_subclass_of($panel, Panel::class) || ! $panel::make()->hasDatabaseNotifications()) {
            throw new InvalidArgumentException('Database notifications require an enabled Panel class.');
        }

        return ['format' => 'laraloop', 'panel' => $panel::make()->key(), 'message' => $this->message, 'tone' => $this->tone, 'description' => $this->description, 'icon' => $this->icon, 'url' => $this->url];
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
