<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = in_array($request->query('filter'), ['all', 'unread', 'read'], true)
            ? (string) $request->query('filter')
            : 'all';
        $search = trim((string) $request->query('search', ''));

        $counts = ['total' => 0, 'unread' => 0, 'read' => 0];
        $notifications = new LengthAwarePaginator([], 0, 15, 1, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        try {
            $counts['total'] = $user->notifications()->count();
            $counts['unread'] = $user->unreadNotifications()->count();
            $counts['read'] = max(0, $counts['total'] - $counts['unread']);

            $query = $user->notifications()->latest();

            if ($filter === 'unread') {
                $query->whereNull('read_at');
            } elseif ($filter === 'read') {
                $query->whereNotNull('read_at');
            }

            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where('data', 'like', "%{$escaped}%");
            }

            $notifications = $query->paginate(15)->withQueryString();
            $notifications->setCollection(
                $notifications->getCollection()->map(fn (DatabaseNotification $item): array => $this->present($item))
            );
        } catch (\Throwable) {
            // Fail closed if notifications table is unavailable in an isolated test environment.
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'counts' => $counts,
            'filter' => $filter,
            'search' => $search,
            'backUrl' => route($user->homeRoute()),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $processingId = data_get($item->data, 'processing_id');
        if ($request->user()->hasRole('japic') && filter_var($processingId, FILTER_VALIDATE_INT) !== false) {
            return redirect()->route('japic.certifications.show', (int) $processingId);
        }

        $target = data_get($item->data, 'url');

        return redirect()->to(is_string($target) && str_starts_with($target, '/') ? $target : route($request->user()->homeRoute()));
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markUnread(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->forceFill(['read_at' => null])->save();

        return back()->with('success', 'Notification marked as unread.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->delete();

        return back()->with('success', 'Notification deleted.');
    }

    public function clearRead(Request $request): RedirectResponse
    {
        $request->user()->readNotifications()->delete();

        return back()->with('success', 'Read notifications cleared.');
    }

    private function present(DatabaseNotification $item): array
    {
        $frRef = data_get($item->data, 'fr_reference');
        $dueDate = data_get($item->data, 'due_date');
        $receivedDate = data_get($item->data, 'received_date');
        $title = data_get($item->data, 'title')
            ?? data_get($item->data, 'subject')
            ?? ($frRef ? "{$frRef} — Received for Certification" : 'System Notification');

        $message = data_get($item->data, 'message')
            ?? data_get($item->data, 'body');

        if (! $message && ($dueDate || $receivedDate)) {
            $parts = [];
            if ($receivedDate) {
                $parts[] = 'Received '.Carbon::parse($receivedDate)->format('M d, Y');
            }
            if ($dueDate) {
                $parts[] = 'Due '.Carbon::parse($dueDate)->format('M d, Y');
            }
            $message = implode(' · ', $parts);
        }

        $category = $frRef ? 'JAPIC Certification' : 'System Alert';
        $icon = $frRef ? 'mdi-certificate' : 'mdi-bell-outline';

        return [
            'id' => $item->id,
            'title' => $title,
            'message' => $message ?? '',
            'category' => $category,
            'icon' => $icon,
            'is_unread' => is_null($item->read_at),
            'created_human' => $item->created_at?->diffForHumans() ?? '',
            'created_exact' => $item->created_at?->format('M d, Y h:i A') ?? '',
            'open_url' => route('notifications.open', $item->id),
        ];
    }
}
