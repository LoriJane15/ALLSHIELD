<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>ECLIP Enrolment Form — Word Editor</title>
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
            <a class="btn" href="{{ $backUrl }}">&larr; Back to PSWDO Workspace</a>
            <span class="title">E-CLIP Enrollment Form Draft</span>
            <span class="badge {{ $canEdit ? '' : 'badge-readonly' }}">
                {{ $canEdit ? 'Word Editor (Auto-Save)' : 'Read-Only View' }}
            </span>
        </div>
        <div class="topbar-right">
            @if($canEdit)
                <form method="POST" action="{{ $regenerateDocxUrl }}" style="display:inline"
                      onsubmit="return confirm('Regenerate the Word draft from the structured form fields? Any manual edits made in ONLYOFFICE will be overwritten.');">
                    @csrf
                    <button type="submit" class="btn">Regenerate from Form</button>
                </form>
            @endif
            <a class="btn" href="{{ $downloadDocxUrl }}">Download .docx</a>
            <a class="btn btn-primary" href="{{ $downloadUrl }}">Download PDF</a>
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
        <div id="onlyoffice-editor"></div>
        <div id="onlyoffice-error" class="fallback-error">
            <h2>Unable to connect to ONLYOFFICE Docs</h2>
            <p>
                Could not load the ONLYOFFICE editor script from <code>{{ $documentServerUrl }}</code>.
                Make sure the ONLYOFFICE Docker container is running:
            </p>
            <p><code>docker compose -f docker-compose.onlyoffice.yml up -d</code></p>
            <p>You can still download the generated Word document using <strong>Download .docx</strong> above.</p>
        </div>
    </main>
</div>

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
</body>
</html>
