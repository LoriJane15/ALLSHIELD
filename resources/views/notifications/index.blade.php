@extends('layouts.skydash-v')
@section('title', 'Notifications Center')
@section('heading', 'Notifications')

@push('styles')
<style>
    .notif-center {
        width: 100%;
        max-width: 1180px;
        margin: 0 auto;
        padding-bottom: 2.5rem;
    }

    .notif-hero {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #fff8eb 100%);
        border: 1.5px solid #cbd5e1;
        border-left: 4px solid #002858;
        border-radius: 16px;
        padding: 1.35rem 1.65rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        box-shadow: 0 2px 10px rgba(0, 40, 88, 0.05);
    }

    .notif-hero-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .notif-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 13px;
        background: #eef4fc;
        border: 1px solid rgba(11, 77, 162, 0.22);
        color: #002858;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        flex-shrink: 0;
    }

    .notif-hero-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #002858;
        margin: 0;
        letter-spacing: -0.02em;
    }

    .notif-hero-sub {
        font-size: 0.84rem;
        color: #475569;
        margin: 0.2rem 0 0;
    }

    .notif-hero-actions {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        flex-wrap: wrap;
    }

    .notif-btn-navy {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #002858;
        color: #ffffff;
        border: 1.5px solid #002858;
        border-radius: 10px;
        padding: 0.52rem 1rem;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .notif-btn-navy:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
        text-decoration: none;
    }

    .notif-btn-outline {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #ffffff;
        color: #002858;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.52rem 0.95rem;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .notif-btn-outline:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .notif-btn-danger-outline {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: #ffffff;
        color: #be123c;
        border: 1.5px solid #fecdd3;
        border-radius: 10px;
        padding: 0.52rem 0.95rem;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .notif-btn-danger-outline:hover {
        background: #fff1f2;
        border-color: #e11d48;
        color: #9f1239;
    }

    .notif-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .notif-kpi-card {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 14px;
        padding: 1rem 1.2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }

    .notif-kpi-label {
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }

    .notif-kpi-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: #002858;
        line-height: 1.1;
    }

    .notif-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }

    .notif-panel {
        background: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .notif-toolbar {
        padding: 0.95rem 1.25rem;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.85rem;
    }

    .notif-tabs {
        display: inline-flex;
        background: #e2e8f0;
        border-radius: 10px;
        padding: 3px;
        gap: 3px;
    }

    .notif-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.42rem 0.9rem;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .notif-tab:hover {
        color: #002858;
        text-decoration: none;
    }

    .notif-tab.is-active {
        background: #ffffff;
        color: #002858;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
    }

    .notif-tab-count {
        background: #eef4fc;
        color: #0b4da2;
        border-radius: 999px;
        padding: 0.08rem 0.45rem;
        font-size: 0.7rem;
        font-weight: 800;
    }

    .notif-search-form {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex: 1;
        max-width: 340px;
    }

    .notif-search-input {
        flex: 1;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.46rem 0.85rem;
        font-size: 0.83rem;
        color: #0f172a;
        background: #ffffff;
        outline: none;
    }

    .notif-search-input:focus {
        border-color: #0b4da2;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.12);
    }

    .notif-list {
        display: flex;
        flex-direction: column;
    }

    .notif-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.05rem 1.35rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
        position: relative;
    }

    .notif-row:last-child {
        border-bottom: none;
    }

    .notif-row.is-unread {
        background: #f5f9ff;
        border-left: 4px solid #0b4da2;
        padding-left: calc(1.35rem - 4px);
    }

    .notif-row:hover {
        background: #f8fafc;
    }

    .notif-row-main {
        display: flex;
        align-items: flex-start;
        gap: 0.9rem;
        min-width: 0;
        flex: 1;
    }

    .notif-row-icon {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
        background: #eef4fc;
        color: #002858;
        border: 1px solid rgba(11, 77, 162, 0.18);
    }

    .notif-row.is-unread .notif-row-icon {
        background: #002858;
        color: #ffffff;
        border-color: #002858;
    }

    .notif-row-title {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.2rem;
        display: flex;
        align-items: center;
        gap: 0.45rem;
        flex-wrap: wrap;
    }

    .notif-unread-pill {
        background: #0b4da2;
        color: #ffffff;
        font-size: 0.65rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.12rem 0.45rem;
        border-radius: 999px;
    }

    .notif-cat-pill {
        background: #f1f5f9;
        color: #475569;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
    }

    .notif-row-msg {
        font-size: 0.83rem;
        color: #475569;
        margin-bottom: 0.35rem;
    }

    .notif-row-meta {
        font-size: 0.74rem;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .notif-row-actions {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        flex-shrink: 0;
        flex-wrap: wrap;
    }

    .notif-act-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.38rem 0.75rem;
        border-radius: 8px;
        font-size: 0.77rem;
        font-weight: 700;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #002858;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .notif-act-btn:hover {
        background: #eef4fc;
        border-color: #0b4da2;
        color: #002858;
        text-decoration: none;
    }

    .notif-act-btn.is-primary {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
    }

    .notif-act-btn.is-primary:hover {
        background: #0b4da2;
        border-color: #0b4da2;
        color: #ffffff;
    }

    .notif-act-btn.is-danger {
        color: #be123c;
        border-color: #fecdd3;
    }

    .notif-act-btn.is-danger:hover {
        background: #fff1f2;
        border-color: #e11d48;
    }

    .notif-empty {
        padding: 3.25rem 1.5rem;
        text-align: center;
        color: #64748b;
    }

    @media (max-width: 767px) {
        .notif-kpi-grid {
            grid-template-columns: 1fr;
        }
        .notif-row {
            flex-direction: column;
        }
        .notif-search-form {
            max-width: 100%;
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
@fragment('history')
<div class="notif-center" data-notification-history>
    <div class="notif-hero">
        <div class="notif-hero-left">
            <div class="notif-hero-icon">
                <i class="mdi mdi-bell-outline"></i>
            </div>
            <div>
                <h1 class="notif-hero-title">Notifications</h1>
                <p class="notif-hero-sub">Dates and times in Philippine Standard Time (UTC+08:00)</p>
            </div>
        </div>
        <div class="notif-hero-actions">
            @if($counts['unread'] > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="m-0">
                    @csrf
                    <button type="submit" class="notif-btn-navy">
                        <i class="mdi mdi-check-all"></i>
                        <span>Mark All as Read</span>
                    </button>
                </form>
            @endif
            @if($counts['read'] > 0)
                <form method="POST" action="{{ route('notifications.clear-read') }}" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="notif-btn-danger-outline">
                        <i class="mdi mdi-delete-sweep-outline"></i>
                        <span>Clear Read</span>
                    </button>
                </form>
            @endif
            <a href="{{ $backUrl }}" class="notif-btn-outline">
                <i class="mdi mdi-arrow-left"></i>
                <span>Back to Dashboard</span>
            </a>
        </div>
    </div>

    <div class="notif-kpi-grid">
        <div class="notif-kpi-card">
            <div>
                <div class="notif-kpi-label">Total Notifications</div>
                <div class="notif-kpi-value">{{ $failed ? '—' : $counts['total'] }}</div>
            </div>
            <div class="notif-kpi-icon" style="background: #eef4fc; color: #002858;">
                <i class="mdi mdi-bell-outline"></i>
            </div>
        </div>
        <div class="notif-kpi-card">
            <div>
                <div class="notif-kpi-label">Unread</div>
                <div class="notif-kpi-value" style="color: #0b4da2;">{{ $failed ? '—' : $counts['unread'] }}</div>
            </div>
            <div class="notif-kpi-icon" style="background: #eff6ff; color: #0b4da2;">
                <i class="mdi mdi-bell-ring-outline"></i>
            </div>
        </div>
        <div class="notif-kpi-card">
            <div>
                <div class="notif-kpi-label">Read</div>
                <div class="notif-kpi-value" style="color: #059669;">{{ $failed ? '—' : $counts['read'] }}</div>
            </div>
            <div class="notif-kpi-icon" style="background: #ecfdf5; color: #059669;">
                <i class="mdi mdi-check-circle-outline"></i>
            </div>
        </div>
    </div>

    <section class="notif-panel" aria-label="Notifications list">
        <div class="notif-toolbar">
            <nav class="notif-tabs" aria-label="Filter notifications">
                <a href="{{ route('notifications.index', array_filter(['filter' => 'all', 'search' => $search])) }}"
                   class="notif-tab {{ $filter === 'all' ? 'is-active' : '' }}" @if($filter === 'all') aria-current="page" @endif>
                    <span>All</span>
                    <span class="notif-tab-count">{{ $failed ? '—' : $counts['total'] }}</span>
                </a>
                <a href="{{ route('notifications.index', array_filter(['filter' => 'unread', 'search' => $search])) }}"
                   class="notif-tab {{ $filter === 'unread' ? 'is-active' : '' }}" @if($filter === 'unread') aria-current="page" @endif>
                    <span>Unread</span>
                    <span class="notif-tab-count">{{ $failed ? '—' : $counts['unread'] }}</span>
                </a>
                <a href="{{ route('notifications.index', array_filter(['filter' => 'read', 'search' => $search])) }}"
                   class="notif-tab {{ $filter === 'read' ? 'is-active' : '' }}" @if($filter === 'read') aria-current="page" @endif>
                    <span>Read</span>
                    <span class="notif-tab-count">{{ $failed ? '—' : $counts['read'] }}</span>
                </a>
            </nav>

            <form method="GET" action="{{ route('notifications.index') }}" class="notif-search-form">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Search notifications..."
                       class="notif-search-input"
                       aria-label="Search notifications">
                <button type="submit" class="notif-btn-navy" style="padding: 0.46rem 0.85rem;" aria-label="Search notifications">
                    <i class="mdi mdi-magnify"></i>
                </button>
                @if($search !== '')
                    <a href="{{ route('notifications.index', ['filter' => $filter]) }}" class="notif-btn-outline" style="padding: 0.46rem 0.75rem;">
                        Clear
                    </a>
                @endif
            </form>
        </div>

        <div class="notif-list">
            @if($failed)
                <p class="notif-empty" role="alert">Notifications could not be loaded. Please try again.</p>
            @else
            @forelse($notifications as $item)
                <article class="notif-row {{ $item['is_unread'] ? 'is-unread' : '' }}">
                    <div class="notif-row-main">
                        <div class="notif-row-icon notification-icon" data-notification-tone="{{ $item['tone'] }}">
                            <i class="mdi {{ $item['icon'] }}" aria-hidden="true"></i>
                        </div>
                        <div style="min-width: 0; flex: 1;">
                            <div class="notif-row-title">
                                <span>{{ $item['title'] }}</span>
                                @if($item['is_unread'])
                                    <span class="notif-unread-pill">Unread</span>
                                @else
                                    <span class="notif-cat-pill">Read</span>
                                @endif
                                <span class="notif-cat-pill">{{ $item['category'] }}</span>
                            </div>
                            @if($item['message'] !== '')
                                <div class="notif-row-msg">{{ $item['message'] }}</div>
                            @endif
                            <div class="notif-row-meta">
                                @if($item['created_iso'])
                                    <time datetime="{{ $item['created_iso'] }}">{{ $item['created_exact'] }}</time>
                                @else
                                    <span>Date and time unavailable</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="notif-row-actions">
                        @if($item['destination'] !== route('notifications.index'))
                            <form method="POST" action="{{ route('notifications.open', $item['id']) }}" class="m-0">
                                @csrf
                                <button type="submit" class="notif-act-btn is-primary">
                                    <i class="mdi mdi-open-in-new" aria-hidden="true"></i>
                                    <span>Open</span>
                                </button>
                            </form>
                        @endif
                        @if($item['is_unread'])
                            <form method="POST" action="{{ route('notifications.mark-read', $item['id']) }}" class="m-0">
                                @csrf
                                <button type="submit" class="notif-act-btn" title="Mark as read">
                                    <i class="mdi mdi-check"></i>
                                    <span>Read</span>
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('notifications.mark-unread', $item['id']) }}" class="m-0">
                                @csrf
                                <button type="submit" class="notif-act-btn" title="Mark as unread">
                                    <i class="mdi mdi-email-outline"></i>
                                    <span>Unread</span>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('notifications.destroy', $item['id']) }}" class="m-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="notif-act-btn is-danger" title="Delete notification" aria-label="Delete notification">
                                <i class="mdi mdi-delete-outline"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="notif-empty">
                    <i class="mdi mdi-bell-outline d-block mb-2" style="font-size: 2.5rem; color: #94a3b8;"></i>
                    <div class="font-weight-bold mb-1" style="font-size: 1rem; color: #002858;">No notifications found</div>
                    <div style="font-size: 0.84rem;">
                        @if($search !== '')
                            No notifications match "{{ $search }}".
                        @elseif($filter === 'unread')
                            You're all caught up! There are no unread notifications.
                        @elseif($filter === 'read')
                            You don't have any read notifications yet.
                        @else
                            You don't have any notifications yet.
                        @endif
                    </div>
                </div>
            @endforelse
            @endif
        </div>

        @if($notifications->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $notifications->onEachSide(1)->links() }}
            </div>
        @endif
    </section>
</div>
@endfragment
@endsection
