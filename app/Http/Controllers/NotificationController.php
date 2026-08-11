<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\NotificationPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    /**
     * Full history page — every authenticated user gets a bell + page.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Notifications/Index', [
            'notifications' => [
                ...$notifications->toArray(),
                'data' => NotificationPresenter::page($notifications->getCollection()),
            ],
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Lightweight poll for the bell — counts plus the newest few items so an
     * open dropdown stays live. One round trip, no page payload.
     */
    public function poll(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(NotificationPresenter::snapshot($user));
    }

    /**
     * Mark a single notification read and follow its link (AJAX-friendly).
     */
    public function read(Request $request, DatabaseNotification $notification): JsonResponse
    {
        $this->authorizeNotification($notification);

        $notification->markAsRead();

        return response()->json(['ok' => true]);
    }

    /**
     * Clear the whole inbox in one click.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return Redirect::back()->with('success', 'All notifications marked as read.');
    }

    private function authorizeNotification(DatabaseNotification $notification): void
    {
        if ($notification->notifiable_type !== User::class || $notification->notifiable_id !== auth()->id()) {
            abort(403, 'Not your notification.');
        }
    }
}
