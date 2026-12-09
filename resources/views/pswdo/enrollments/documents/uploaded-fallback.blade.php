<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Uploaded Final {{ $documentLabel }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body { background: #e2e8f0; color: #0f172a; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; display: flex; flex-direction: column; }
        .uploaded-toolbar { align-items: center; background: #0f172a; border-bottom: 1px solid rgba(255,255,255,.08); color: #f8fafc; display: flex; gap: .75rem; justify-content: space-between; padding: .7rem 1.25rem; box-shadow: 0 2px 10px rgba(15,23,42,.18); z-index: 10; }
        .uploaded-toolbar-title { display: flex; align-items: center; gap: .5rem; font-size: .95rem; font-weight: 700; letter-spacing: .01em; }
        .uploaded-toolbar-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .uploaded-toolbar a, .uploaded-toolbar button { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); border-radius: 8px; color: #fff; cursor: pointer; font: inherit; font-size: .82rem; font-weight: 600; padding: .48rem .95rem; text-decoration: none; transition: background .15s ease, border-color .15s ease; }
        .uploaded-toolbar a:hover, .uploaded-toolbar button:hover { background: rgba(255,255,255,.2); border-color: rgba(255,255,255,.32); }
        .uploaded-toolbar .btn-download { background: #1d4ed8; border-color: #2563eb; }
        .uploaded-toolbar .btn-download:hover { background: #1e40af; border-color: #1d4ed8; }
        .uploaded-missing-banner { align-items: center; background: #fffbeb; border-bottom: 1px solid #fcd34d; color: #92400e; display: flex; font-size: .84rem; gap: .6rem; justify-content: center; padding: .55rem 1.25rem; text-align: center; }
        .uploaded-document-frame { border: 0; flex: 1; min-height: 0; width: 100%; background: #e2e8f0; }
        .uploaded-missing-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 14px; box-shadow: 0 10px 28px rgba(15,23,42,.08); margin: 3.5rem auto; max-width: 520px; padding: 2rem 2.25rem; text-align: center; }
        .uploaded-missing-card h2 { font-size: 1.1rem; font-weight: 700; color: #0f172a; margin: 0 0 .65rem; }
        .uploaded-missing-card p { color: #475569; font-size: .9rem; line-height: 1.55; margin: .45rem 0; }
        @media print {
            .uploaded-toolbar, .uploaded-missing-banner { display: none !important; }
            .uploaded-document-frame { height: 100vh; }
        }
    </style>
</head>
<body>
    <nav class="uploaded-toolbar" aria-label="Uploaded final document actions">
        <a href="{{ $backUrl }}">&larr; Back to Workspace</a>
        <strong class="uploaded-toolbar-title">Uploaded Final {{ $documentLabel }}</strong>
        <div class="uploaded-toolbar-actions">
            @if(!empty($fallbackHtml))
                <button type="button" onclick="printUploadedDocument()">Print</button>
            @endif
            @if(!empty($downloadUrl))
                <a class="btn-download" href="{{ $downloadUrl }}">Download PDF</a>
            @endif
        </div>
    </nav>

    <div class="uploaded-missing-banner" role="status">
        <span>
            The uploaded file <strong>{{ $document->original_filename }}</strong> is not stored on this local server.
            @if(!empty($fallbackHtml))
                Showing the saved {{ $documentLabel }} instead.
            @endif
        </span>
    </div>

    @if(!empty($fallbackHtml))
        <iframe class="uploaded-document-frame" id="uploadedDocumentFrame" srcdoc="{{ $fallbackHtml }}" title="Saved {{ $documentLabel }}"></iframe>
    @else
        <div class="uploaded-missing-card">
            <h2>Uploaded Final File Unavailable Locally</h2>
            <p><strong>Document:</strong> {{ $documentLabel }}</p>
            <p><strong>File:</strong> {{ $document->original_filename }}</p>
            @if($document->uploaded_at)
                <p><strong>Uploaded:</strong> {{ $document->uploaded_at->format('M d, Y h:i A') }}</p>
            @endif
            <p>This document was finalized with an uploaded PDF on another environment, and the file is not present in this server's local private storage.</p>
        </div>
    @endif

    <script>
        function printUploadedDocument() {
            var frame = document.getElementById('uploadedDocumentFrame');
            if (frame && frame.contentWindow) {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                    return;
                } catch (error) {}
            }
            window.print();
        }
    </script>
</body>
</html>
