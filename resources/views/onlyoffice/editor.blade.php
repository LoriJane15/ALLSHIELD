<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>{{ $pageTitle }} — Word Editor</title>
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f1f5f9; color: #0f172a; }
        .layout { display: flex; flex-direction: column; height: 100vh; }
        .topbar {
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
            padding: 10px 16px; background: #ffffff; border-bottom: 1px solid #cbd5e1;
        }
        .topbar-left { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .topbar-right { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .title { font-size: 14px; font-weight: 600; color: #0f172a; }
        .badge {
            display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 9999px;
            font-size: 12px; font-weight: 500; background: #e0f2fe; color: #0369a1;
        }
        .badge-readonly { background: #e2e8f0; color: #334155; }
        .btn {
            display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 6px;
            border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;
            font-size: 13px; font-weight: 500; text-decoration: none; cursor: pointer;
        }
        .btn:hover { background: #f8fafc; }
        .btn-primary { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff; }
        .btn-primary:hover { background: #1e40af; }
        .notice {
            padding: 8px 16px; font-size: 13px; background: #fef3c7; color: #92400e;
            border-bottom: 1px solid #fcd34d; display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .status-flash {
            padding: 8px 16px; font-size: 13px; background: #dcfce7; color: #166534;
            border-bottom: 1px solid #86efac;
        }
        .editor-wrap { flex: 1; position: relative; min-height: 0; }
        #onlyoffice-editor { width: 100%; height: 100%; }
        .fallback-error {
            display: none; padding: 24px; max-width: 640px; margin: 40px auto;
            background: #ffffff; border: 1px solid #fecaca; border-radius: 8px; color: #7f1d1d;
        }
        .fallback-error h2 { margin: 0 0 8px; font-size: 16px; }
        .fallback-error p { margin: 0 0 12px; font-size: 14px; color: #334155; line-height: 1.5; }
        .fallback-error code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
    </style>
</head>
<body>
<div class="layout">
    <header class="topbar">
        <div class="topbar-left">
            <a class="btn" href="{{ $backUrl }}">&larr; {{ $backLabel }}</a>
            <span class="title">{{ $pageTitle }}</span>
            <span class="badge {{ $canEdit ? '' : 'badge-readonly' }}">
                {{ $canEdit ? 'Word Editor (Auto-Save)' : 'Read-Only View' }}
            </span>
        </div>
        <div class="topbar-right">
            @if($canEdit && filled($regenerateDocxUrl))
                <form method="POST" action="{{ $regenerateDocxUrl }}" style="display:inline"
                      onsubmit="return confirm('Regenerate the Word draft from the structured form fields? Any manual edits made in ONLYOFFICE will be overwritten.');">
                    @csrf
                    <button type="submit" class="btn">Regenerate from Form</button>
                </form>
            @endif
            @if(! empty($downloadDocxUrl))
                <a class="btn" href="{{ $downloadDocxUrl }}">Download .docx</a>
            @endif
            @if(! empty($downloadUrl))
                <a class="btn btn-primary" href="{{ $downloadUrl }}">Download PDF</a>
            @endif
        </div>
    </header>

    @if(session('status'))
        <div class="status-flash">{{ session('status') }}</div>
    @endif

    @if($hasNewerFormRevision)
        <div class="notice">
            <span>The structured form fields were updated after your last Word edit. You can keep your custom Word edits or click <strong>Regenerate from Form</strong> to rebuild the .docx from the latest form fields.</span>
        </div>
    @endif

    <main class="editor-wrap">
        @if(! empty($preparing))
            <div id="onlyoffice-preparing" style="display:flex;align-items:center;justify-content:center;height:100%;padding:24px;">
                <div style="background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:28px 32px;max-width:460px;text-align:center;box-shadow:0 4px 16px rgba(15,23,42,.06);">
                    <div style="width:36px;height:36px;margin:0 auto 14px;border:3px solid #cbd5e1;border-top-color:#1d4ed8;border-radius:50%;animation:oo-spin .8s linear infinite;"></div>
                    <div style="font-size:15px;font-weight:600;color:#0f172a;margin-bottom:6px;">Preparing Word document&hellip;</div>
                    <div id="onlyoffice-prep-status" style="font-size:13px;color:#475569;">Converting draft layout into editable .docx format.</div>
                </div>
            </div>
            <style>@keyframes oo-spin { to { transform: rotate(360deg); } }</style>
        @else
            <div id="onlyoffice-editor"></div>
            <div id="onlyoffice-error" class="fallback-error">
                @if(($cdrPreview ?? false) || ($japicPreview ?? false))
                    <p role="status">OnlyOffice is temporarily unavailable. Your saved draft is unchanged. Please try Preview Draft again.</p>
                @else
                <h2>Unable to connect to ONLYOFFICE Docs</h2>
                <p>
                    Could not load the ONLYOFFICE editor script from <code>{{ $documentServerUrl }}</code>.
                    Make sure the ONLYOFFICE Docker container is running:
                </p>
                <p><code>docker compose -f docker-compose.onlyoffice.yml up -d</code></p>
                <p>You can still download the generated Word document using <strong>Download .docx</strong> above.</p>
                @endif
            </div>
        @endif
    </main>
</div>

@if(! empty($preparing))
<script>
    (function () {
        var pollUrl = @json($pollConvertUrl);
        var csrfToken = @json(csrf_token());
        var statusEl = document.getElementById('onlyoffice-prep-status');
        var attempts = 0;

        function poll() {
            attempts++;
            fetch(pollUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin'
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.ready) {
                    window.location.reload();
                    return;
                }
                if (data && data.error) {
                    if (statusEl) statusEl.textContent = 'Conversion failed: ' + data.error;
                    return;
                }
                if (attempts < 45) {
                    setTimeout(poll, 700);
                } else if (statusEl) {
                    statusEl.textContent = 'Conversion is taking longer than expected. Try refreshing the page.';
                }
            })
            .catch(function () {
                if (attempts < 45) {
                    setTimeout(poll, 1000);
                } else if (statusEl) {
                    statusEl.textContent = 'Could not reach server while preparing document. Try refreshing.';
                }
            });
        }

        setTimeout(poll, 500);
    })();
</script>
@else
<script src="{{ $documentServerUrl }}/web-apps/apps/api/documents/api.js" onerror="showOnlyOfficeError()"></script>
<script>
    function showOnlyOfficeError() {
        var editorEl = document.getElementById('onlyoffice-editor');
        var errorEl = document.getElementById('onlyoffice-error');
        if (editorEl) editorEl.style.display = 'none';
        if (errorEl) errorEl.style.display = 'block';
    }

    (function () {
        if (typeof window.DocsAPI === 'undefined') {
            showOnlyOfficeError();
            return;
        }
        var config = @json($editorConfig);
        new window.DocsAPI.DocEditor('onlyoffice-editor', config);
    })();
</script>
@endif
</body>
</html>
