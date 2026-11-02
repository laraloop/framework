<?php

declare(strict_types=1);

namespace Laraloop\Operations;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Laraloop\Notifications\Notification as Feedback;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

/** @internal Native, independently retryable database delivery. */
final class OperationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public bool $deleteWhenMissingModels = true;

    /** @param class-string<Panel> $panel
     * @param array{message:string,tone:string,description:?string} $result */
    public function __construct(string $operationId, private readonly string $panel, private readonly array $result)
    {
        $this->id = $operationId;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! method_exists($notifiable, 'notifications')) {
            return false;
        }

        return ! $notifiable->notifications()->whereKey($this->id)->exists();
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $panel = app(PanelRegistry::class)->get($this->panel::make()->key());
        if (! $panel->hasDatabaseNotifications() || $panel::class !== $this->panel) {
            throw new \LogicException('The Operation notification Panel is no longer available.');
        }
        $feedback = Feedback::make($this->result['message'])->description($this->result['description']);
        match ($this->result['tone']) {
            'warning' => $feedback->warning(), 'error' => $feedback->error(), default => $feedback->success()
        };

        return [...$feedback->toDatabase($this->panel), 'operation_id' => $this->id];
    }
}
