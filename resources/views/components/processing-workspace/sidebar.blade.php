@php
    $roleLabel = fn (?string $role) => match ($role) {
        '39th_ib' => '39th IB',
        'japic' => 'JAPIC',
        'pswdo' => 'PSWDO',
        default => str((string) $role)->replace('_', ' ')->title(),
    };
@endphp
<aside class="process-workspace-sidebar" aria-label="Document activity">
    <section class="process-side-card" id="process-comments">
        <button class="process-side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $sidebarId }}-comments" aria-expanded="true" aria-controls="{{ $sidebarId }}-comments">
            <span>Comments &amp; Remarks <span class="process-side-count">({{ $comments->count() }})</span></span><i class="mdi mdi-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="process-side-body collapse show" id="{{ $sidebarId }}-comments">
            <div class="process-comment-list" aria-label="Process comments">
                @forelse($comments as $comment)
                    @php
                        $author = $comment->user?->name ?? 'Former user';
                        $initials = collect(preg_split('/\s+/', trim($author)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
                        $profileImage = $comment->user?->profileImageUrl();
                    @endphp
                    <article class="process-comment">
                        <div class="process-comment-head">
                            <span class="process-comment-avatar" aria-hidden="true">
                                @if($profileImage)
                                    <img src="{{ $profileImage }}" alt="" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                    <span hidden>{{ $initials ?: '?' }}</span>
                                @else
                                    <span>{{ $initials ?: '?' }}</span>
                                @endif
                            </span>
                            <div><div class="process-comment-name">{{ $author }}</div><span class="process-comment-role">{{ $roleLabel($comment->author_role) }}</span><div class="process-comment-time"><time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('M d, Y · h:i A') }}</time></div></div>
                        </div>
                        <p class="process-comment-text">{{ $comment->text }}</p>
                    </article>
                @empty
                    <p class="text-muted small mb-0">No comments yet.</p>
                @endforelse
            </div>
            {{-- Hosting actions authorize view, and these process comment abilities delegate to view. --}}
            @if($canComment)
                <form class="process-comment-form" method="POST" action="{{ $commentAction }}">
                    @csrf
                    <label class="small font-weight-bold" for="{{ $sidebarId }}-comment-text">Write a comment</label>
                    <textarea class="form-control @error('text') is-invalid @enderror" id="{{ $sidebarId }}-comment-text" name="text" maxlength="2000" required>{{ old('text') }}</textarea>
                    @error('text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button class="btn btn-primary btn-sm mt-2" type="submit"><i class="mdi mdi-send mr-1"></i> Post Comment</button>
                </form>
            @endif
        </div>
    </section>
    <section class="process-side-card" id="process-document-history">
        <button class="process-side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $sidebarId }}-history" aria-expanded="false" aria-controls="{{ $sidebarId }}-history">
            <span>Document History</span><i class="mdi mdi-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="process-side-body collapse" id="{{ $sidebarId }}-history">
            @if(isset($cdrRevisions))
                @php $revisionDetails = $events->whereNotNull('version')->keyBy('version'); @endphp
                @forelse($cdrRevisions as $revision)
                    @php $details = $revisionDetails->get($revision->version_number); @endphp
                    @if($loop->first)<ol class="process-history-list">@endif
                    <li class="process-history-item">
                        <div class="process-history-title">Version {{ $revision->version_number }} · {{ ucfirst($revision->state) }}{{ $revision->id === $currentCdrRevisionId ? ' · Current' : '' }}</div>
                        <div class="process-history-context">{{ $details['title'] ?? ($revision->state === 'final' ? 'Final CDR Uploaded' : ($loop->first && $revision->source === 'workspace' ? 'Draft Created' : 'Draft Updated')) }} · {{ $revision->source === 'onlyoffice' ? 'OnlyOffice' : 'CDR Workspace' }}</div>
                        <div class="process-history-meta">{{ $revision->saver?->name ?? 'Account unavailable' }}</div>
                        <div class="process-history-meta"><time datetime="{{ $revision->created_at->toIso8601String() }}">{{ $revision->created_at->format('F j, Y, g:i A') }}</time></div>
                        @if($summary = $details['context'] ?? ($revision->source === 'onlyoffice' ? \App\Models\Ib39CdrStatusHistory::ONLYOFFICE_SUMMARY : null))
                            <div class="process-history-context">{{ $summary }}</div>
                        @endif
                        <a href="{{ route('ib39.cdr.history.download', [$historyCdr, $revision->id]) }}" class="small">Download version {{ $revision->version_number }}</a>
                    </li>
                    @if($loop->last)</ol>@endif
                @empty
                    <p class="text-muted small mb-0">No document revisions have been saved.</p>
                @endforelse
            @elseif($events->isEmpty())
                <p class="text-muted small mb-0">No document activity has been recorded.</p>
            @else
                <ol class="process-history-list">
                    @foreach($events as $event)
                        <li class="process-history-item">
                            <div class="process-history-title">{{ $event['title'] }}</div>
                            @if($event['context'])<div class="process-history-context">{{ $event['context'] }}</div>@endif
                            <div class="process-history-meta">{{ $event['actor'] }}@if($event['source'] ?? null) · {{ $event['source'] === 'onlyoffice' ? 'OnlyOffice' : 'CDR Workspace' }}@elseif($event['role']) · {{ $roleLabel($event['role']) }}@endif</div>
                            <div class="process-history-meta">@if($event['at'])<time datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->format($sidebarId === 'cdr' ? 'F j, Y, g:i A' : 'M d, Y · h:i A') }}</time>@else Date unavailable @endif</div>
                            @if($event['download_url'] ?? null)
                                <a href="{{ $event['download_url'] }}" class="small">Download Word version</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </section>
</aside>
