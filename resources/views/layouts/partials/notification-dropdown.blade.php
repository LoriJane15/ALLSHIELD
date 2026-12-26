@php($unread = $notificationInbox['counts']['unread'])
@if (!($menuOnly ?? false))
    <li class="nav-item dropdown me-2 d-flex align-items-center notification-inbox"
        data-notification-inbox data-snapshot-url="{{ route('notifications.snapshot') }}"
        data-notification-owner="{{ auth()->id() }}" data-notification-revision="{{ $notificationInbox['revision'] }}"
        data-notification-changed="{{ session('notification_changed') ? '1' : '0' }}">
        <a class="notification-indicator-btn" href="{{ route('notifications.index') }}" id="notificationDropdown"
           role="button" aria-expanded="false" aria-controls="notificationMenu" title="Notifications"
           aria-label="Notifications" data-notification-trigger>
            <i class="mdi mdi-bell-outline" aria-hidden="true"></i>
            @if ($unread > 0)
                <span class="notif-count-badge" data-notification-badge aria-label="{{ $unread }} unread notifications">
                    {{ $unread > 99 ? '99+' : $unread }}
                </span>
            @endif
        </a>
        <div class="dropdown-menu dropdown-menu-end navbar-dropdown notif-dropdown-menu"
             id="notificationMenu" aria-labelledby="notificationDropdown" data-notification-menu>
@endif
            <div class="notif-dropdown-header">
                <div>
                    <strong>Notifications</strong>
                    @unless ($notificationInbox['failed'])
                        <span class="notif-menu-count" aria-live="polite">{{ $unread }} unread</span>
                    @endunless
                </div>
                @if ($unread > 0)
                    <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="m-0">
                        @csrf
                        <button type="submit" class="notif-menu-mark">Mark All as Read</button>
                    </form>
                @endif
            </div>
            <div class="notif-dropdown-list">
                @if ($notificationInbox['failed'])
                    <p class="notif-menu-empty" role="status">Notifications could not be loaded. Please try again.</p>
                @else
                    @forelse ($notificationInbox['items'] as $item)
                        <form method="POST" action="{{ route('notifications.open', $item['id']) }}" class="m-0">
                            @csrf
                            <button type="submit" class="notif-inbox-row {{ $item['is_unread'] ? 'is-unread' : '' }}">
                                <span class="notification-icon" data-notification-tone="{{ $item['tone'] }}">
                                    <i class="mdi {{ $item['icon'] }}" aria-hidden="true"></i>
                                </span>
                                <span class="notif-inbox-copy">
                                    <strong>{{ $item['title'] }}</strong>
                                    @if ($item['message'] !== '')
                                        <span>{{ $item['message'] }}</span>
                                    @endif
                                    <span class="notif-inbox-meta">
                                        @if ($item['created_iso'])
                                            <time datetime="{{ $item['created_iso'] }}">{{ $item['created_exact'] }}</time>
                                            @if ($item['created_human'])
                                                <span class="notif-inbox-relative">{{ $item['created_human'] }}</span>
                                            @endif
                                        @else
                                            <span>Date and time unavailable</span>
                                        @endif
                                    </span>
                                </span>
                                @if ($item['is_unread'])
                                    <span class="notif-inbox-unread">Unread</span>
                                @endif
                            </button>
                        </form>
                    @empty
                        <p class="notif-menu-empty">No notifications yet.</p>
                    @endforelse
                @endif
            </div>
            <div class="notif-dropdown-footer">
                @if ($notificationInbox['items']->isNotEmpty())
                    <span class="notif-menu-zone">Philippine Standard Time (UTC+08:00)</span>
                @endif
                <a href="{{ route('notifications.index') }}" class="notif-manage-btn">
                    <span>View All Notifications</span>
                    <i class="mdi mdi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
@if (!($menuOnly ?? false))
        </div>
    </li>
@endif
