@extends($layout)

@section('title', 'Messages')
@section('heading', 'Private Messages')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/superadmin-dashboard.css') }}">
<style>
    .chat-shell-wrap {
        width: 100%;
    }

    /* Main Chat Workspace Card */
    .shield-chat {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.95);
        border-radius: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -12px rgba(0, 40, 88, 0.12);
        overflow: hidden;
    }

    .shield-chat__grid {
        min-height: 560px;
    }

    /* Left Sidebar */
    .shield-chat__sidebar {
        border-right: 1px solid var(--sa-slate-200);
        background: #fafbfd;
        display: flex;
        flex-direction: column;
    }

    .sidebar-header-box {
        padding: 1.1rem 1.15rem;
        border-bottom: 1px solid var(--sa-slate-200);
        background: #ffffff;
    }

    .sidebar-header-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.85rem;
    }

    .sidebar-header-title h2 {
        font-size: 0.98rem;
        font-weight: 800;
        color: var(--sa-slate-900);
        letter-spacing: -0.01em;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .sidebar-header-title .chat-icon-badge {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        background: var(--sa-primary-light);
        color: var(--sa-primary);
        border: 1px solid rgba(0, 40, 88, 0.14);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .new-chat-box {
        background: var(--sa-slate-50);
        border: 1px solid var(--sa-slate-200);
        border-radius: 12px;
        padding: 0.78rem;
    }

    .new-chat-box label {
        font-size: 0.69rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--sa-slate-500);
        margin-bottom: 0.4rem;
    }

    .chat-recipient-select {
        border-radius: 9px 0 0 9px !important;
        border: 1px solid var(--sa-slate-200) !important;
        font-size: 0.8rem !important;
        color: var(--sa-slate-800) !important;
        background-color: #ffffff !important;
    }

    .chat-recipient-select:focus {
        border-color: var(--sa-royal) !important;
        box-shadow: 0 0 0 2px rgba(11, 77, 162, 0.14) !important;
    }

    .chat-open-btn {
        background: linear-gradient(135deg, var(--sa-primary), var(--sa-royal));
        border: none;
        color: #ffffff !important;
        border-radius: 0 9px 9px 0 !important;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 0 0.9rem;
        transition: filter 0.18s ease;
    }

    .chat-open-btn:hover:not(:disabled) {
        filter: brightness(1.08);
    }

    .chat-sidebar-search {
        padding: 0.65rem 1rem;
        border-bottom: 1px solid var(--sa-slate-100);
        background: #ffffff;
    }

    .shield-chat__list {
        flex: 1 1 auto;
        max-height: calc(100vh - 385px);
        min-height: 340px;
        overflow-y: auto;
        padding: 0.35rem 0;
    }

    .shield-chat__list::-webkit-scrollbar {
        width: 5px;
    }

    .shield-chat__list::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    .shield-chat__conversation {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        padding: 0.82rem 1.15rem;
        border-left: 3px solid transparent;
        border-bottom: 1px solid var(--sa-slate-100);
        color: var(--sa-slate-700);
        text-decoration: none !important;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        position: relative;
    }

    .shield-chat__conversation:hover {
        background: #f1f5f9;
        color: var(--sa-slate-900);
    }

    .shield-chat__conversation.active {
        background: var(--sa-primary-light);
        border-left-color: var(--sa-gold);
        color: var(--sa-primary);
    }

    .contact-avatar {
        width: 40px;
        height: 40px;
        border-radius: 11px;
        background: linear-gradient(135deg, var(--sa-primary) 0%, var(--sa-royal) 100%);
        color: #ffffff;
        font-weight: 700;
        font-size: 0.86rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        position: relative;
        box-shadow: 0 3px 8px rgba(0, 40, 88, 0.22);
    }

    .contact-status-dot {
        position: absolute;
        bottom: -2px;
        right: -2px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid #ffffff;
    }

    .contact-status-dot.active { background: #10b981; }
    .contact-status-dot.inactive { background: #94a3b8; }

    .contact-info {
        min-width: 0;
        flex: 1 1 auto;
    }

    .contact-name {
        font-size: 0.84rem;
        font-weight: 700;
        color: var(--sa-slate-900);
    }

    .contact-role {
        font-size: 0.72rem;
        color: var(--sa-slate-500);
        display: block;
    }

    .unread-pill {
        background: var(--sa-gold);
        color: #001c3d;
        font-size: 0.68rem;
        font-weight: 800;
        padding: 0.16rem 0.5rem;
        border-radius: 9999px;
        box-shadow: 0 2px 6px rgba(248, 160, 0, 0.35);
    }

    /* Conversation Thread Panel */
    .chat-workspace-panel {
        display: flex;
        flex-direction: column;
        background: #ffffff;
    }

    .chat-thread-header {
        padding: 1rem 1.35rem;
        border-bottom: 1px solid var(--sa-slate-200);
        background: linear-gradient(180deg, #ffffff 0%, #fafbfc 100%);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .thread-user-info {
        display: flex;
        align-items: center;
        gap: 0.85rem;
    }

    .thread-user-avatar {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: linear-gradient(135deg, var(--sa-primary) 0%, var(--sa-royal) 100%);
        color: #ffffff;
        font-weight: 700;
        font-size: 0.92rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 3px 10px rgba(0, 40, 88, 0.22);
    }

    .thread-security-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--sa-primary);
        background: var(--sa-primary-light);
        border: 1px solid rgba(0, 40, 88, 0.14);
        padding: 0.35rem 0.75rem;
        border-radius: 9999px;
    }

    .shield-chat__thread {
        flex: 1 1 auto;
        height: calc(100vh - 430px);
        min-height: 360px;
        overflow-y: auto;
        background: #f8fafc;
        padding: 1.35rem;
    }

    .shield-chat__thread::-webkit-scrollbar {
        width: 6px;
    }

    .shield-chat__thread::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }

    .shield-chat__message {
        max-width: 75%;
        margin-bottom: 1.15rem;
    }

    .shield-chat__bubble {
        background: #ffffff;
        border: 1px solid var(--sa-slate-200) !important;
        border-radius: 14px 14px 14px 3px !important;
        padding: 0.8rem 1.05rem !important;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        color: var(--sa-slate-800);
    }

    .shield-chat__message.is-mine {
        margin-left: auto;
    }

    .shield-chat__message.is-mine .shield-chat__bubble {
        background: linear-gradient(135deg, #002858 0%, #0b4da2 100%);
        border: 1px solid #002858 !important;
        border-radius: 14px 14px 3px 14px !important;
        color: #ffffff;
        box-shadow: 0 6px 16px -4px rgba(0, 40, 88, 0.32);
    }

    .shield-chat__message.is-mine .shield-chat__meta {
        text-align: right;
    }

    .shield-chat__message.is-mine .shield-chat__reference {
        border-color: rgba(255, 255, 255, 0.22) !important;
        background: rgba(255, 255, 255, 0.12);
    }

    .shield-chat__message.is-mine .shield-chat__reference a,
    .shield-chat__message.is-mine .shield-chat__reference span {
        color: #ffffff !important;
    }

    .shield-chat__body {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        font-size: 0.85rem;
        line-height: 1.55;
    }

    .shield-chat__reference {
        font-size: 0.76rem;
        background: rgba(0, 40, 88, 0.04);
        border-radius: 8px;
        padding: 0.42rem 0.65rem;
    }

    .shield-chat__meta {
        font-size: 0.71rem;
        color: var(--sa-slate-400);
        margin-top: 0.3rem;
        padding: 0 0.2rem;
    }

    .shield-chat__footer {
        padding: 1.05rem 1.35rem;
        border-top: 1px solid var(--sa-slate-200);
        background: #ffffff;
    }

    .chat-doc-ref-field {
        position: relative;
    }

    .chat-doc-ref-field > i {
        position: absolute;
        inset-inline-start: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--sa-slate-500);
        pointer-events: none;
    }

    .chat-doc-ref-field > input {
        padding-inline-start: 2rem;
        border-color: var(--sa-slate-200);
        border-radius: 10px;
        font-size: 0.84rem;
    }

    .chat-doc-ref-field > input:focus {
        border-color: var(--sa-primary);
        box-shadow: none;
    }

    .chat-doc-ref-panel,
    .chat-doc-ref-selected {
        background: #fff;
        border: 1px solid var(--sa-slate-200);
        border-radius: 10px;
    }

    .chat-doc-ref-panel {
        max-height: min(10rem, 24vh);
        overflow-y: auto;
    }

    .chat-doc-ref-option,
    .chat-doc-ref-remove {
        border: 0;
        background: transparent;
        color: var(--sa-primary);
    }

    .chat-doc-ref-option {
        width: 100%;
        padding: 0.45rem 0.65rem;
        overflow-wrap: anywhere;
        text-align: left;
    }

    .chat-doc-ref-option:hover,
    .chat-doc-ref-option:focus-visible,
    .chat-doc-ref-remove:hover {
        background: var(--sa-slate-50);
    }

    .chat-doc-ref-remove {
        flex: 0 0 2rem;
        align-self: stretch;
        border-radius: 0 9px 9px 0;
    }

    .chat-doc-ref-label {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        color: var(--sa-primary);
        font-size: 0.82rem;
    }

    .chat-doc-ref-label > span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .chat-doc-ref-label small {
        display: block;
        color: var(--sa-slate-600);
        font-size: 0.75rem;
    }

    .chat-doc-ref-box :focus-visible {
        outline: 2px solid var(--sa-primary);
        outline-offset: -2px;
    }

    .chat-textarea {
        border-radius: 10px 0 0 10px !important;
        border: 1.5px solid var(--sa-slate-200) !important;
        font-size: 0.84rem !important;
        padding: 0.65rem 0.95rem !important;
        resize: none;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .chat-textarea:focus {
        border-color: var(--sa-royal) !important;
        box-shadow: 0 0 0 3px rgba(11, 77, 162, 0.12) !important;
    }

    .btn-send-message {
        background: linear-gradient(135deg, var(--sa-primary) 0%, var(--sa-royal) 100%);
        border: none;
        color: #ffffff !important;
        font-weight: 700;
        font-size: 0.84rem;
        padding: 0.65rem 1.3rem;
        border-radius: 0 10px 10px 0 !important;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        box-shadow: 0 4px 12px rgba(0, 40, 88, 0.24);
        transition: filter 0.18s ease, box-shadow 0.18s ease;
    }

    .btn-send-message:hover:not(:disabled) {
        filter: brightness(1.08);
        box-shadow: 0 6px 16px rgba(0, 40, 88, 0.34);
    }

    .chat-empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 4rem 2rem;
        flex-grow: 1;
        background: #f8fafc;
    }

    .chat-empty-icon {
        width: 62px;
        height: 62px;
        border-radius: 16px;
        background: var(--sa-primary-light);
        color: var(--sa-primary);
        border: 1px solid rgba(0, 40, 88, 0.14);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.85rem;
        margin-bottom: 1.1rem;
    }

    .chat-load-older-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.38rem 0.95rem;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 700;
        background: #ffffff;
        color: var(--sa-royal);
        border: 1px solid #bfd7f5;
        box-shadow: 0 2px 6px rgba(0, 40, 88, 0.06);
        transition: all 0.18s ease;
    }

    .chat-load-older-btn:hover {
        background: var(--sa-royal);
        color: #ffffff;
        border-color: var(--sa-royal);
    }

    @media (max-width: 767.98px) {
        .shield-chat__sidebar { border-right: 0; border-bottom: 1px solid var(--sa-slate-200); }
        .shield-chat__list { max-height: 260px; min-height: 160px; }
        .shield-chat__thread { height: 46vh; }
        .shield-chat__message { max-width: 92%; }
    }
</style>
@endpush

@section('content')
<div class="sa-dashboard-wrapper sa-dashboard-clean sa-dashboard-shield chat-shell-wrap">
    {{-- Executive Page Header --}}
    <div class="sa-page-header">
        <div>
            <h1 class="sa-hero-title">Private Messages</h1>
            <p class="sa-hero-subtitle">Secure direct messaging and SHIELD document referencing across authorized stakeholder accounts</p>
        </div>
        <div class="sa-header-chips">
            <span class="sa-header-chip">
                <i class="icon-bubbles" aria-hidden="true"></i>
                <strong>{{ $conversationItems->count() }}</strong>
                <span>{{ Str::plural('Conversation', $conversationItems->count()) }}</span>
            </span>
            <span class="sa-header-chip">
                <span class="sa-pulse-dot"></span>
                <span>Private Channel</span>
            </span>
        </div>
    </div>

    {{-- Main Chat Container --}}
    <div class="shield-chat" data-chat
         @if ($selectedConversation)
             data-poll-url="{{ route('chat.messages.index', $selectedConversation) }}"
             data-read-url="{{ route('chat.conversations.read', $selectedConversation) }}"
         @endif>
        <div class="row g-0 shield-chat__grid">
            {{-- Left Sidebar: Conversations --}}
            <aside class="col-md-4 col-lg-3 shield-chat__sidebar" aria-label="Conversations">
                <div class="sidebar-header-box">
                    <div class="sidebar-header-title">
                        <h2>
                            <span class="chat-icon-badge"><i class="icon-bubbles" aria-hidden="true"></i></span>
                            <span>Messages</span>
                        </h2>
                        <span class="sa-stat-badge sa-badge-primary">{{ $conversationItems->count() }}</span>
                    </div>
                    <div class="new-chat-box">
                        <form method="POST" action="{{ route('chat.conversations.store') }}" data-start-conversation>
                            @csrf
                            <label for="chat-recipient" class="form-label d-block">Start a conversation</label>
                            <div class="input-group">
                                <select id="chat-recipient" name="recipient_id" class="form-select form-control form-control-sm chat-recipient-select" required>
                                    <option value="">Select an account</option>
                                    @foreach ($recipients as $recipient)
                                        <option value="{{ $recipient['id'] }}" @selected(old('recipient_id') == $recipient['id'])>
                                            {{ $recipient['name'] }} — {{ $recipient['role'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm chat-open-btn" type="submit" @disabled($recipients->isEmpty())>Open</button>
                            </div>
                            @error('recipient_id')
                                <div class="text-danger small mt-2">{{ $message }}</div>
                            @enderror
                            @if ($recipients->isEmpty())
                                <p class="text-muted small mb-0 mt-2">No other active supported accounts are available.</p>
                            @endif
                        </form>
                    </div>
                </div>

                @if ($conversationItems->isNotEmpty())
                    <div class="chat-sidebar-search">
                        <div class="sa-search-box" style="width: 100%;">
                            <i class="mdi mdi-magnify"></i>
                            <input type="text" id="chatContactFilter" placeholder="Filter conversations..." autocomplete="off">
                        </div>
                    </div>
                @endif

                {{-- Conversation List --}}
                <div class="shield-chat__list" data-conversation-list>
                    @forelse ($conversationItems as $conversation)
                        @php
                            $initials = collect(explode(' ', $conversation['name']))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                        @endphp
                        <a href="{{ route('chat.conversations.show', $conversation['id']) }}"
                           class="shield-chat__conversation {{ $conversation['is_selected'] ? 'active' : '' }}"
                           data-conversation-id="{{ $conversation['id'] }}"
                           data-contact-search="{{ strtolower($conversation['name'].' '.$conversation['role']) }}"
                           @if ($conversation['is_selected']) aria-current="page" @endif>
                            <div class="contact-avatar">
                                <span>{{ $initials ?: 'U' }}</span>
                                <span class="contact-status-dot {{ $conversation['is_active'] ? 'active' : 'inactive' }}" title="{{ $conversation['is_active'] ? 'Active' : 'Inactive' }}"></span>
                            </div>
                            <div class="contact-info">
                                <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                    <span class="contact-name text-truncate">{{ $conversation['name'] }}</span>
                                    <span class="unread-pill {{ $conversation['unread_count'] > 0 ? '' : 'd-none' }}"
                                          data-conversation-unread aria-label="{{ $conversation['unread_count'] }} unread messages">
                                        {{ $conversation['unread_count_text'] }}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="contact-role text-truncate">{{ $conversation['role'] }}</span>
                                    <span class="sa-stat-badge {{ $conversation['is_active'] ? 'sa-badge-royal' : 'sa-badge-amber' }}" style="font-size: 0.62rem; padding: 0.12rem 0.45rem;">
                                        {{ $conversation['is_active'] ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-4 text-center text-muted" data-no-conversations>
                            <i class="icon-bubbles d-block mb-2" style="font-size: 2rem; color: #94a3b8;" aria-hidden="true"></i>
                            <strong>You have no conversations yet.</strong>
                            <p class="small text-muted mt-1 mb-0">Select an account above to start messaging.</p>
                        </div>
                    @endforelse
                </div>
            </aside>

            {{-- Right Panel: Active Conversation --}}
            <section class="col-md-8 col-lg-9 chat-workspace-panel" aria-label="Selected conversation">
                @if ($selectedConversation)
                    @php
                        $selInitials = collect(explode(' ', $selectedParticipant['name']))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                    @endphp
                    {{-- Thread Header --}}
                    <header class="chat-thread-header">
                        <div class="thread-user-info">
                            <div class="thread-user-avatar">
                                <span>{{ $selInitials ?: 'U' }}</span>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <h2 class="h6 mb-0 fw-bold text-dark">{{ $selectedParticipant['name'] }}</h2>
                                    <span class="sa-status-pill {{ $selectedParticipant['is_active'] ? 'approved' : 'pending' }}" style="padding: 0.16rem 0.55rem; font-size: 0.68rem;">
                                        <span class="sa-status-dot"></span>
                                        <span>{{ $selectedParticipant['is_active'] ? 'Active' : 'Inactive' }}</span>
                                    </span>
                                </div>
                                <p class="text-muted small mb-0">{{ $selectedParticipant['role'] }}</p>
                            </div>
                        </div>
                        <div class="thread-security-tag">
                            <i class="mdi mdi-lock"></i>
                            <span>Private Conversation</span>
                        </div>
                    </header>

                    {{-- Thread Message Body --}}
                    <div class="shield-chat__thread" data-message-thread
                         data-latest-id="{{ $messages->last()?->id ?? 0 }}"
                         data-oldest-id="{{ $messages->first()?->id ?? 0 }}">
                        <div class="text-center mb-3 {{ $hasOlderMessages ? '' : 'd-none' }}" data-load-older-wrap>
                            <button type="button" class="chat-load-older-btn" data-load-older>
                                <i class="mdi mdi-arrow-up-circle-outline"></i>
                                <span>Load older messages</span>
                            </button>
                        </div>

                        <div class="text-center text-muted py-5 {{ $messages->isEmpty() ? '' : 'd-none' }}" data-no-messages>
                            <div class="chat-empty-icon mx-auto" style="width: 50px; height: 50px; font-size: 1.45rem;">
                                <i class="mdi mdi-message-text-outline"></i>
                            </div>
                            <strong class="text-dark">No messages yet. Send the first message.</strong>
                            <p class="small text-muted mt-1">Start communication with {{ $selectedParticipant['name'] }}.</p>
                        </div>

                        <div data-message-list>
                            @foreach ($messages as $message)
                                <article class="shield-chat__message mb-3 {{ $message->sender_id === auth()->id() ? 'is-mine' : '' }}"
                                         data-message-id="{{ $message->id }}">
                                    <div class="shield-chat__bubble rounded p-3 border">
                                        <div class="shield-chat__body">{{ $message->body }}</div>
                                        @if ($reference = $messageReferences->get($message->id))
                                            <div class="mt-2 pt-2 border-top shield-chat__reference">
                                                @if ($reference['available'])
                                                    <a href="{{ $reference['preview_url'] }}" target="_blank" rel="noopener noreferrer"
                                                       class="font-weight-bold" data-document-reference>
                                                        <i class="icon-doc mr-1" aria-hidden="true"></i>{{ $reference['label'] }}
                                                    </a>
                                                @else
                                                    <span class="text-muted" data-document-reference-unavailable>
                                                        <i class="icon-doc mr-1" aria-hidden="true"></i>{{ $reference['label'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                    <div class="shield-chat__meta text-muted small mt-1">
                                        <span>{{ $message->sender->name }}</span>
                                        <span aria-hidden="true"> · </span>
                                        <time datetime="{{ $message->created_at->toIso8601String() }}"
                                              title="{{ $message->created_at->format('M j, Y g:i A') }} UTC"
                                              data-chat-time>{{ $message->created_at->format('M j, Y g:i A') }} UTC</time>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>

                    {{-- Footer Composer --}}
                    <footer class="shield-chat__footer">
                        @if ($canSend)
                            <form method="POST" action="{{ route('chat.messages.store', $selectedConversation) }}" data-message-form>
                                @csrf
                                @if ($canSearchDocumentReferences)
                                    <div class="chat-doc-ref-box mb-2" data-document-picker="{{ route('chat.conversations.document-references.index', $selectedConversation) }}">
                                        <input type="hidden" name="document_reference" data-document-reference-input>
                                        <div class="chat-doc-ref-field" data-document-field>
                                            <label for="chat-document-search" class="visually-hidden">Search reference document</label>
                                            <i class="icon-magnifier" aria-hidden="true"></i>
                                            <input id="chat-document-search" type="search" class="form-control form-control-sm" data-document-search
                                                placeholder="Search reference document" maxlength="100" autocomplete="off" aria-controls="chat-document-panel">
                                        </div>
                                        <div class="chat-doc-ref-selected" data-document-selected hidden>
                                            <div class="d-flex justify-content-between">
                                                <div class="px-2 py-1" data-document-selected-label></div>
                                                <button type="button" class="chat-doc-ref-remove" data-document-remove aria-label="Remove document reference">
                                                    <i class="icon-close" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div id="chat-document-panel" class="chat-doc-ref-panel mt-1" data-document-panel hidden>
                                            <ul class="list-unstyled mb-0" data-document-results aria-label="Matching documents"></ul>
                                            <p class="small text-muted px-2 py-1 mb-0" data-document-status hidden></p>
                                            <button type="button" class="chat-doc-ref-option small" data-document-more hidden>Load more</button>
                                        </div>
                                        <span class="visually-hidden" data-document-announcement role="status"></span>
                                    </div>
                                @endif
                                <label for="chat-message" class="visually-hidden">Message</label>
                                <div class="input-group">
                                    <textarea id="chat-message" name="body" class="form-control chat-textarea" rows="2" maxlength="5000"
                                              placeholder="Type a private message…" required data-message-input></textarea>
                                    <button class="btn btn-send-message" type="submit" data-send-button>
                                        <i class="mdi mdi-send"></i>
                                        <span>Send</span>
                                    </button>
                                </div>
                                <div class="text-danger small mt-2 d-none" role="alert" data-message-error></div>
                            </form>
                        @else
                            <div class="alert alert-secondary mb-0" role="status" style="border-radius: 10px;">
                                <i class="mdi mdi-alert-circle-outline me-1"></i> This conversation is read-only because a participant account is inactive.
                            </div>
                        @endif
                    </footer>
                @else
                    {{-- Empty Selection State --}}
                    <div class="chat-empty-state" data-no-selection>
                        <div class="chat-empty-icon">
                            <i class="icon-bubbles" aria-hidden="true"></i>
                        </div>
                        <h2 class="h5 fw-bold text-dark mb-2">Select an account to start a private conversation.</h2>
                        <p class="text-muted mb-0" style="max-width: 420px; font-size: 0.875rem;">
                            Only you and the selected account can view its messages. All communications and document references are encrypted and confidential.
                        </p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const contactFilter = document.getElementById('chatContactFilter');
        const conversations = document.querySelectorAll('[data-contact-search]');

        if (contactFilter) {
            contactFilter.addEventListener('input', function (e) {
                const term = e.target.value.toLowerCase().trim();
                conversations.forEach(function (item) {
                    const text = item.getAttribute('data-contact-search') || '';
                    item.classList.toggle('d-none', Boolean(term) && !text.includes(term));
                });
            });
        }
    });
</script>
@endpush
