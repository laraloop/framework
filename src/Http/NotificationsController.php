<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Cursor;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laraloop\Notifications\NotificationData;
use Laraloop\Notifications\NotificationQuery;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;

/** @internal Personal notifications for the resolved, authorized Panel. */
final class NotificationsController
{
    public function __construct(private readonly PanelRegistry $panels) {}

    public function index(Request $request): JsonResponse
    {
        $data = Validator::make($request->query(), ['filter' => ['sometimes', 'required', Rule::in(['all', 'unread'])], 'cursor' => ['sometimes', 'required', 'string']])->validate();
        $cursor = isset($data['cursor']) ? Cursor::fromEncoded($data['cursor']) : null;
        if (isset($data['cursor'])) {
            $parameters = $cursor?->toArray() ?? [];
            if (Validator::make($parameters, ['created_at' => ['required', 'date'], 'id' => ['required', 'uuid']])->fails() || ! is_string($parameters['created_at'] ?? null) || ! is_string($parameters['id'] ?? null) || ! is_bool($parameters['_pointsToNextItems'] ?? null)) {
                throw ValidationException::withMessages(['cursor' => __('validation.string', ['attribute' => 'cursor'])]);
            }
        }
        $panel = $this->panel($request);
        $query = NotificationQuery::for($this->recipient($request), $panel);
        if (($data['filter'] ?? 'all') === 'unread') {
            $query->whereNull('read_at');
        }
        $page = $query->reorder()->orderByDesc('created_at')->orderByDesc('id')->cursorPaginate(20, ['*'], 'cursor', $cursor);

        return response()->json([
            'items' => $page->getCollection()->map(fn ($item) => NotificationData::from($item, $panel))->values(),
            'nextCursor' => $page->nextCursor()?->encode(),
            'unreadCount' => NotificationQuery::for($this->recipient($request), $panel)->whereNull('read_at')->count(),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['unreadCount' => NotificationQuery::for($this->recipient($request), $this->panel($request))->whereNull('read_at')->count()]);
    }

    public function markAllRead(Request $request): Response
    {
        NotificationQuery::for($this->recipient($request), $this->panel($request))->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function update(Request $request): Response
    {
        Validator::make($request->all(), ['read' => ['required', function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_bool($value)) {
                $fail(__('validation.boolean', ['attribute' => $attribute]));
            }
        }]])->validate();
        $notification = NotificationQuery::for($this->recipient($request), $this->panel($request))->findOrFail((string) $request->route('notification'));
        $request->input('read') ? $notification->markAsRead() : $notification->markAsUnread();

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        NotificationQuery::for($this->recipient($request), $this->panel($request))->findOrFail((string) $request->route('notification'))->delete();

        return response()->noContent();
    }

    private function panel(Request $request): Panel
    {
        return $this->panels->get((string) $request->route('_laraloop_panel'));
    }

    private function recipient(Request $request): Model
    {
        $user = $request->user();
        if (! $user instanceof Model || ! method_exists($user, 'notifications')) {
            throw new \LogicException('Database notifications require an Eloquent notifiable user.');
        }

        return $user;
    }
}
