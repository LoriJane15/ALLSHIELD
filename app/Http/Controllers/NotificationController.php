<?php

namespace App\Http\Controllers;

use App\Support\NotificationPresentation;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Throwable;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationPresentation $presentation) {}

    public function index(Request $request): Response
    {
        if (! $this->inboxOwnerMatches($request)) {
            return response('', 409)->header('Cache-Control', 'private, no-store');
        }
        $user = $request->user();
        $filter = $request->query('filter');
        $filter = in_array($filter, ['unread', 'read'], true) ? $filter : 'all';
        $term = $request->query('search');
        $search = is_string($term) ? Str::substr(trim($term), 0, 150) : '';
        $inbox = $this->presentation->inbox($request);
        $failed = $inbox['failed'];
        $notifications = new LengthAwarePaginator([], 0, 15);

        if (! $failed) {
            try {
                $query = $this->presentation->ordered($user);
                if ($filter === 'unread') {
                    $query->whereNull('read_at');
                } elseif ($filter === 'read') {
                    $query->whereNotNull('read_at');
                }

                if ($search === '') {
                    $total = $inbox['counts'][$filter === 'all' ? 'total' : $filter];
                    $notifications = $query->paginate(15, total: $total)->withQueryString();
                    $notifications->setCollection($this->presentation->items($notifications->getCollection(), $user));
                } else {
                    // Search only visible text so a guessed reference cannot reveal a redacted case.
                    $page = LengthAwarePaginator::resolveCurrentPage();
                    $first = ($page - 1) * 15;
                    $matches = [];
                    $total = 0;
                    foreach ($query->lazy(100)->chunk(100) as $batch) {
                        foreach ($this->presentation->items(collect($batch), $user) as $item) {
                            if (Str::contains($item['title'].' '.$item['message'], $search, ignoreCase: true)) {
                                if ($total >= $first && $total < $first + 15) {
                                    $matches[] = $item;
                                }
                                $total++;
                            }
                        }
                    }
                    $notifications = new LengthAwarePaginator($matches, $total, 15, $page, [
                        'path' => $request->url(),
                        'query' => $request->query(),
                    ]);
                }
            } catch (Throwable $exception) {
                report($exception);
                $failed = true;
            }
        }

        $view = view('notifications.index', [
            'notifications' => $notifications,
            'counts' => $inbox['counts'],
            'filter' => $filter,
            'search' => $search,
            'failed' => $failed,
            'backUrl' => route($user->homeRoute()),
        ]);
        $fragment = $request->header('X-Notification-History') === '1';

        return response($fragment ? $view->fragment('history') : $view, $fragment && $failed ? 503 : 200)
            ->header('Cache-Control', 'private, no-store');
    }

    public function snapshot(Request $request): JsonResponse
    {
        if (! $this->inboxOwnerMatches($request)) {
            return response()->json(['message' => 'Your session has changed.'], 409)
                ->header('Cache-Control', 'private, no-store');
        }
        $inbox = $this->presentation->inbox($request);
        $payload = $inbox['failed'] ? ['message' => 'Notifications could not be loaded.'] : [
            'unread' => $inbox['counts']['unread'],
            'revision' => $inbox['revision'],
            'menu' => view('layouts.partials.notification-dropdown', [
                'notificationInbox' => $inbox,
                'menuOnly' => true,
            ])->render(),
        ];

        return response()->json($payload, $inbox['failed'] ? 503 : 200)->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $this->owned($request, $notification);
        $presented = $this->presentation->items(collect([$item]), $request->user())->sole();
        $this->markOwnedRead($request, $notification);
        $redirect = redirect()->to($presented['destination'])->with('notification_changed', true);

        return $presented['restricted'] ? $redirect->with('error', 'The related record is no longer available to your account.') : $redirect;
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->markOwnedRead($request, $notification);

        return back()->with('success', 'Notification marked as read.')->with('notification_changed', true);
    }

    public function markUnread(Request $request, string $notification): RedirectResponse
    {
        $this->owned($request, $notification)->markAsUnread();

        return back()->with('success', 'Notification marked as unread.')->with('notification_changed', true);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $now = now();
        $request->user()->unreadNotifications()->reorder()->update(['read_at' => $now, 'updated_at' => $now]);

        return back()->with('success', 'All notifications marked as read.')->with('notification_changed', true);
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $this->owned($request, $notification)->delete();

        return back()->with('success', 'Notification deleted.')->with('notification_changed', true);
    }

    public function clearRead(Request $request): RedirectResponse
    {
        $request->user()->readNotifications()->reorder()->delete();

        return back()->with('success', 'Read notifications cleared.')->with('notification_changed', true);
    }

    private function owned(Request $request, string $notification): DatabaseNotification
    {
        return $this->ownedQuery($request, $notification)->firstOrFail();
    }

    private function markOwnedRead(Request $request, string $notification): void
    {
        $query = $this->ownedQuery($request, $notification);
        $now = now();
        if ((clone $query)->whereNull('read_at')->update(['read_at' => $now, 'updated_at' => $now]) === 0) {
            $query->firstOrFail();
        }
    }

    private function ownedQuery(Request $request, string $notification): MorphMany
    {
        abort_unless(Str::isUuid($notification), 404);

        return $request->user()->notifications()->reorder()->whereKey($notification);
    }

    private function inboxOwnerMatches(Request $request): bool
    {
        $owner = $request->header('X-Notification-Owner');

        return $owner === null || $owner === (string) $request->user()->getKey();
    }
}
