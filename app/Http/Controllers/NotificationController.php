<?php

namespace App\Http\Controllers;

use App\Support\ShellCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $user = auth()->user();

        if ($request->boolean('preview') && $request->wantsJson()) {
            $items = $user->notifications()
                ->latest()
                ->limit(6)
                ->get()
                ->map(static function ($n): array {
                    $data = is_array($n->data) ? $n->data : [];

                    return [
                        'id' => (string) $n->id,
                        'title' => (string) ($data['title'] ?? 'Workspace update'),
                        'message' => (string) ($data['message'] ?? ($data['body'] ?? '')),
                        'href' => (string) ($data['url'] ?? ($data['action_url'] ?? route('notifications.index'))),
                        'type' => (string) ($data['type'] ?? 'info'),
                        'unread' => $n->read_at === null,
                        'time' => $n->created_at ? $n->created_at->diffForHumans(short: true) : '',
                    ];
                })
                ->values()
                ->all();

            return response()->json([
                'success' => true,
                'unread_count' => ShellCache::unreadNotificationsCount($user),
                'items' => $items,
            ]);
        }

        $notifications = $user->notifications()->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        $notification = $user->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
            ShellCache::forgetUserUnread((int) $user->id);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => ShellCache::unreadNotificationsCount($user),
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = auth()->user();
        $user->unreadNotifications->markAsRead();
        ShellCache::forgetUserUnread((int) $user->id);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:mark_read,delete'],
            'notification_ids' => ['required', 'array', 'min:1'],
            'notification_ids.*' => ['string', 'max:64'],
        ]);

        $user = auth()->user();
        $query = $user->notifications()->whereIn('id', $validated['notification_ids']);

        if ($validated['action'] === 'delete') {
            $deleted = (int) $query->delete();
            ShellCache::forgetUserUnread((int) $user->id);

            return back()->with('success', "Dismissed {$deleted} notification(s).");
        }

        $unread = (clone $query)->whereNull('read_at')->get();
        $count = $unread->count();
        $unread->each->markAsRead();
        ShellCache::forgetUserUnread((int) $user->id);

        return back()->with('success', "Marked {$count} notification(s) as read.");
    }
}
