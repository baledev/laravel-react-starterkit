<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificationIndexRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * Show the notifications of the signed-in user, newest first.
     */
    public function index(NotificationIndexRequest $request): Response
    {
        $statuses = $request->selected('status');

        return Inertia::render('notifications/index', [
            'notifications' => $request->user()->notifications()
                ->when(count($statuses) === 1, fn (Builder $query) => in_array('unread', $statuses, true)
                    ? $query->whereNull('read_at')
                    : $query->whereNotNull('read_at'))
                ->orderBy($request->sortColumn(), $request->sortDirection())
                ->orderBy('id', $request->sortDirection())
                ->simplePaginate($request->perPage())
                ->withQueryString()
                ->through(fn (DatabaseNotification $notification): array => [
                    'id' => $notification->id,
                    'message' => $notification->data['message'] ?? '',
                    'params' => $notification->data['params'] ?? (object) [],
                    'url' => $notification->data['url'] ?? null,
                    'createdAt' => $notification->created_at->toIso8601String(),
                    'isRead' => $notification->read_at !== null,
                ]),
            'query' => $request->tableState(),
        ]);
    }

    /**
     * Mark one notification as read.
     */
    public function update(Request $request, string $notification): RedirectResponse
    {
        $request->user()->unreadNotifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back();
    }

    /**
     * Mark every notification as read.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
