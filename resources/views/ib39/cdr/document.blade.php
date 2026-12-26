@if(isset($uploadedDocument))
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Uploaded Final CDR</title>
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body { background: #334155; color: #0f172a; font-family: Arial, sans-serif; display: flex; flex-direction: column; }
        .uploaded-toolbar { align-items: center; background: #1e293b; color: #fff; display: flex; gap: .75rem; justify-content: space-between; padding: .75rem 1rem; }
        .uploaded-toolbar-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .uploaded-toolbar a, .uploaded-toolbar button { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); border-radius: 6px; color: #fff; cursor: pointer; font: inherit; font-size: .82rem; font-weight: 700; padding: .45rem .85rem; text-decoration: none; }
        .uploaded-toolbar a:hover, .uploaded-toolbar button:hover { background: rgba(255,255,255,.22); }
        .uploaded-document-frame { border: 0; flex: 1; min-height: 0; width: 100%; }
        .uploaded-image-stage { align-items: flex-start; display: flex; flex: 1; justify-content: center; overflow: auto; padding: 1.5rem; }
        .uploaded-image-stage img { background: #fff; box-shadow: 0 6px 24px rgba(0,0,0,.3); height: auto; max-width: 100%; }
        .uploaded-missing-banner { align-items: center; background: #fef3c7; border-bottom: 1px solid #f59e0b; color: #78350f; display: flex; font-size: .85rem; gap: .5rem; justify-content: space-between; padding: .6rem 1rem; }
        .uploaded-missing-card { background: #fff; border-radius: 10px; box-shadow: 0 6px 24px rgba(0,0,0,.22); margin: 3rem auto; max-width: 540px; padding: 1.75rem 2rem; text-align: center; }
        .uploaded-missing-card h2 { font-size: 1.1rem; margin: 0 0 .5rem; }
        .uploaded-missing-card p { color: #475569; font-size: .9rem; line-height: 1.5; margin: .4rem 0; }
        @media print {
            .uploaded-toolbar, .uploaded-missing-banner { display: none !important; }
            body, .uploaded-image-stage { background: #fff; padding: 0; }
            .uploaded-image-stage img { box-shadow: none; max-height: 100vh; max-width: 100%; object-fit: contain; }
            .uploaded-document-frame { height: 100vh; }
        }
    </style>
</head>
<body>
    <nav class="uploaded-toolbar" aria-label="Uploaded final CDR actions">
        <a href="{{ $backUrl }}">&larr; Back to Custodial Debriefing Report Workspace</a>
        <strong>Actual Uploaded Final CDR</strong>
        <div class="uploaded-toolbar-actions">
            @if($canPrintUploaded)
                <button type="button" onclick="printUploadedDocument()">Print</button>
            @endif
            @if($uploadedDownloadUrl)
                <a href="{{ $uploadedDownloadUrl }}">Download</a>
            @endif
        </div>
    </nav>

    @if($uploadedFileMissing ?? false)
        <div class="uploaded-missing-banner" role="status">
            <span>
                The uploaded file <strong>{{ $uploadedDocument->original_filename }}</strong> is not stored on this local server.
                @if(!empty($fallbackPreviewUrl))
                    Showing the saved CDR document instead.
                @endif
            </span>
        </div>
        @if(!empty($fallbackPreviewUrl))
            <iframe class="uploaded-document-frame" id="uploadedDocumentFrame" src="{{ $fallbackPreviewUrl }}" title="Saved CDR document"></iframe>
        @else
            <div class="uploaded-missing-card">
                <h2>Uploaded Final CDR File Unavailable Locally</h2>
                <p><strong>File:</strong> {{ $uploadedDocument->original_filename }}</p>
                @if($uploadedDocument->finalized_at)
                    <p><strong>Finalized:</strong> {{ $uploadedDocument->finalized_at->format('M d, Y h:i A') }}</p>
                @endif
                <p>This CDR was finalized with an uploaded file on another environment, and the file is not present in this server's local private storage.</p>
            </div>
        @endif
    @elseif($uploadedDocument->mime_type === 'application/pdf')
        <iframe class="uploaded-document-frame" id="uploadedDocumentFrame" src="{{ $uploadedFileUrl }}#toolbar=0&amp;navpanes=0" title="Uploaded final CDR"></iframe>
    @else
        <div class="uploaded-image-stage">
            <img src="{{ $uploadedFileUrl }}" alt="Uploaded final CDR">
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
@else
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $isFinal ? 'CDR Final Copy' : 'CDR Draft Preview' }}</title>
    <style>
@unless($embedded ?? false)
@page{size:A4;margin:0}
@endunless
{{ ($embedded ?? false) ? '.cdr-official-embed, .cdr-official-embed *' : '*' }} {
    box-sizing: border-box;
}
{{ ($embedded ?? false) ? '.cdr-official-embed' : 'body' }} {
    font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
    color: #000;
    font-size: 11pt;
    line-height: 1.35;
    margin: 0;
    background: {{ ($embedded ?? false) ? '#f1f5f9' : '#525659' }};
    padding-bottom: {{ ($embedded ?? false) ? '0' : '40px' }};
}

/* Screen toolbar */
.toolbar {
    background: #1e293b;
    color: #fff;
    padding: 10px 20px;
    position: sticky;
    top: 0;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 10px rgba(0,0,0,.3);
}
.toolbar a {
    color: #e2e8f0;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 6px;
    background: rgba(255,255,255,.1);
    transition: background .15s ease;
}
.toolbar a:hover {
    background: rgba(255,255,255,.2);
    color: #fff;
}
.toolbar button {
    background: #002858;
    border: 1px solid #0b4da2;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    padding: 6px 18px;
    border-radius: 6px;
    cursor: pointer;
    transition: background .15s ease;
}
.toolbar button:hover {
    background: #0b4da2;
}

/* Word Document Multi-page Container */
.word-doc-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 28px;
    padding: 24px 0;
}

/* Individual A4 Word Paper Sheet */
.word-page {
    background: #ffffff;
    width: 210mm;
    min-height: 297mm;
    padding: 18mm 18mm 16mm 18mm;
    box-shadow: 0 6px 20px rgba(0,0,0,.35), 0 1px 4px rgba(0,0,0,.2);
    border: 1px solid #d1d5db;
    position: relative;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

/* Page Indicator Badge on Screen */
.page-number-tag {
    position: absolute;
    top: -12px;
    right: 14px;
    background: #1e293b;
    color: #94a3b8;
    font-size: 8pt;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    letter-spacing: .05em;
    user-select: none;
}

/* Content wrapper between header and footer */
.page-content {
    flex: 1 0 auto;
    display: flex;
    flex-direction: column;
    padding: 6px 0;
}

/* Draft Watermark / Badge */
.draft-mark {
    border: 2px dashed #dc2626;
    background: #fef2f2;
    color: #dc2626;
    font-size: 11pt;
    font-weight: 800;
    letter-spacing: .12em;
    text-align: center;
    padding: 4px;
    margin-bottom: 10px;
}
.draft-mark.final-banner {
    border: 2px solid #16a34a;
    background: #f0fdf4;
    color: #16a34a;
}

/* Official Header */
.cdr-print-header, .cdr-print-footer {
    display: none;
}
.official-header, .official-footer {
    flex-shrink: 0;
    page-break-inside: avoid;
    break-inside: avoid;
}
.cdr-furniture {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
}
.cdr-furniture td {
    padding: 0;
    vertical-align: middle;
}
.cdr-logo {
    width: auto;
    height: auto;
    max-width: 100%;
    object-fit: contain;
    vertical-align: middle;
}
.official-header {
    border-bottom: 1.5px solid #000;
    padding-bottom: 4px;
    margin-bottom: 10px;
}
.header-logo-left, .header-logo-right {
    width: 40pt;
    height: 36pt;
}
.header-logo-left img { max-width: 29pt; max-height: 36pt; }
.header-logo-right img { max-width: 36pt; max-height: 36pt; }
.header-logo-right, .footer-right { text-align: right; }
.header-center, .footer-center {
    text-align: center;
}
.confidential-badge {
    display: block;
    font-family: Stencil, "Arial Black", Impact, sans-serif;
    color: #5b9bd5;
    font-size: 14pt;
    font-weight: bold;
    letter-spacing: .22em;
    margin-bottom: 2px;
}
.vision-badge {
    display: block;
    font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
    color: #595959;
    font-size: 7.5pt;
    font-weight: bold;
    font-style: italic;
    letter-spacing: .02em;
}
/* Official Footer */
.official-footer {
    border-top: 1.5px solid #000;
    padding-top: 4px;
    margin-top: 12px;
}
.footer-left, .footer-right {
    width: 116pt;
    height: 44pt;
}
.footer-left img { max-width: 116pt; max-height: 44pt; }
.footer-right img { max-width: 78pt; max-height: 44pt; }
.confidential-badge-footer {
    display: block;
    font-family: Stencil, "Arial Black", Impact, sans-serif;
    color: #5b9bd5;
    font-size: 14pt;
    font-weight: bold;
    letter-spacing: .22em;
}
.motto-text {
    display: block;
    font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
    color: #595959;
    font-size: 8pt;
    font-style: italic;
    font-weight: bold;
}
/* Unit Header */
.unit-heading {
    text-align: center;
    font-size: 10.5pt;
    line-height: 1.25;
    margin-bottom: 6px;
}
.unit-heading strong {
    display: block;
    font-size: 11pt;
    font-weight: bold;
    letter-spacing: .06em;
}
.unit-heading span {
    font-size: 10pt;
}

.cdr-main-title {
    text-align: center;
    font-size: 11.5pt;
    font-weight: bold;
    letter-spacing: .02em;
    margin: 4px 0 1px;
}
.cdr-doc-date {
    text-align: center;
    font-size: 11pt;
    margin-bottom: 6px;
}

/* FR Photo Frame */
.fr-photo-frame {
    border: 1.5px solid #000;
    width: 140px;
    height: 168px;
    margin: 0 auto 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    background: #fff;
    overflow: hidden;
}
.fr-photo-frame img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.fr-photo-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #9ca3af;
    font-size: 10pt;
    font-weight: bold;
}

.cover-sub-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 10.5pt;
    font-weight: bold;
    margin: 8px 0 6px;
    padding: 0 2px;
}

/* Section Headings */
.document-section {
    margin-bottom: 6px;
}
.document-section h2.section-title {
    font-size: 11pt;
    font-weight: bold;
    margin: 6px 0 3px;
    letter-spacing: .01em;
    border: 0;
    background: transparent;
    padding: 0;
}
.document-section.heading-only h2.section-title {
    text-align: left;
    margin: 8px 0 3px;
}

/* Tables */
table.cdr-table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid #000;
    margin-bottom: 8px;
    font-size: 10pt;
    line-height: 1.3;
    table-layout: fixed;
}
table.cdr-table th, table.cdr-table td {
    border: 1px solid #000;
    padding: 4px 6px;
    vertical-align: top;
    font-size: 10pt;
    overflow-wrap: anywhere;
}
table.cdr-table th {
    font-weight: bold;
    background: #f8fafc;
    text-align: left;
    font-size: 10pt;
}
table.cdr-table thead th {
    text-align: center;
    font-size: 9.5pt;
    font-weight: bold;
    letter-spacing: .02em;
}
table.cdr-table td.cell-label {
    width: 36%;
    font-weight: bold;
}
table.cdr-table td.cell-end {
    text-align: center;
    font-weight: bold;
    letter-spacing: .2em;
    padding: 3px;
}

.section-na-text {
    font-weight: bold;
    font-size: 11pt;
    margin: 4px 0 8px;
}

.formatted p {
    margin: 0 0 .4em;
    font-size: 11pt;
}
.formatted ul {
    margin: .2em 0;
    padding-left: 1.5em;
    font-size: 11pt;
}

/* Signatures Section */
.signatures {
    margin-top: 28px;
    page-break-inside: avoid;
}
.signature-grid {
    display: flex;
    align-items: flex-start;
    justify-content: space-around;
    text-align: center;
}
.signature-item {
    min-width: 200px;
}
.signature-name {
    font-size: 11pt;
    font-weight: bold;
    text-decoration: underline;
    text-transform: uppercase;
    letter-spacing: .01em;
    display: block;
    margin-bottom: 2px;
}
.signature-role {
    font-size: 11pt;
    font-weight: normal;
    display: block;
}

@if($embedded ?? false)
.cdr-official-embed {
    overflow-x: auto;
    border-radius: 10px;
}
.cdr-official-embed .word-doc-container {
    padding: 1rem;
}
.cdr-official-embed .word-page {
    width: min(100%, 210mm);
    padding: 1.5rem;
    box-shadow: 0 2px 12px rgba(15, 23, 42, .10);
}
@else
@unless($pdfMode ?? false)
@media print {
@endunless
    @page {
        size: A4 portrait;
        margin: 92pt 18mm 74pt;
    }
    .toolbar, .page-number-tag {
        display: none !important;
    }
    body {
        background: transparent !important;
        padding: 0 !important;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .word-doc-container {
        display: block !important;
        padding: 0 !important;
        gap: 0 !important;
    }
    .word-page {
        display: block !important;
        box-shadow: none !important;
        border: none !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: 0 !important;
        page-break-after: always !important;
        break-after: page !important;
    }
    .word-page:last-child {
        page-break-after: auto !important;
        break-after: auto !important;
    }
    .word-page > .official-header, .word-page > .official-footer {
        display: none !important;
    }
    .cdr-print-header, .cdr-print-footer {
        display: block !important;
        position: fixed;
        left: 0;
        right: 0;
        margin: 0;
    }
    .cdr-print-header { top: -80pt; }
    .cdr-print-footer { bottom: -60pt; }
@unless($pdfMode ?? false)
}
@endunless
@endif
    </style>
</head>
<body>

@unless(($embedded ?? false) || ($pdfMode ?? false))
<nav class="toolbar">
    <div><a href="{{ $backUrl ?? route('ib39.cdr.show', $cdr) }}">&larr; Back to Custodial Debriefing Report Workspace</a></div>
    <div style="font-size: 13px; font-weight: bold; color: #cbd5e1;">
        Official Custodial Debriefing Report
    </div>
    <div style="display:flex; gap:.5rem;">
        @if($canPrint ?? true)
            @if($printUrl ?? null)
                <a href="{{ $printUrl }}" target="_blank" rel="noopener">Print</a>
            @else
                <button onclick="window.print()">Print</button>
            @endif
        @endif
        @if($downloadUrl ?? null)
            <a href="{{ $downloadUrl }}">Download</a>
        @endif
    </div>
</nav>
@endunless

@php
$cdrLogos = [];
foreach (['10thID.png', '39th.png', 'Footer1.png', 'atr.jpg'] as $logo) {
    $assetPath = 'assets/39th/'.$logo;
    $localPath = public_path($assetPath);
    if (! is_readable($localPath)) {
        continue;
    }

    if ($pdfMode ?? false) {
        $bytes = file_get_contents($localPath);
        if ($bytes !== false) {
            $mime = $logo === 'atr.jpg' ? 'image/jpeg' : 'image/png';
            $cdrLogos[$logo] = 'data:'.$mime.';base64,'.base64_encode($bytes);
        }
    } else {
        $cdrLogos[$logo] = asset($assetPath);
    }
}

$docPages = [
    1 => [
        'blocks' => [['section', 'cover'], ['section', 'personal']],
    ],
    2 => [
        'blocks' => [['section', 'physical'], ['repeatable', 'parents_family'], ['repeatable', 'siblings']],
    ],
    3 => [
        'blocks' => [['repeatable', 'children'], ['repeatable', 'government_relatives'], ['repeatable', 'ugm_relatives']],
    ],
    4 => [
        'blocks' => [['section', 'neutralization'], ['section', 'entry_background'], ['repeatable', 'party_member_courses'], ['repeatable', 'npa_member_courses'], ['repeatable', 'mass_activist_courses']],
    ],
    5 => [
        'blocks' => [['repeatable', 'violent_activities'], ['repeatable', 'non_violent_activities']],
    ],
    6 => [
        'blocks' => [['section', 'order_of_battle'], ['section', 'composition'], ['section', 'disposition'], ['section', 'strength_firearms'], ['section', 'training'], ['section', 'logistics']],
    ],
    7 => [
        'blocks' => [['section', 'strategy_tactics'], ['section', 'combat_effectiveness'], ['section', 'plans'], ['repeatable', 'personalities']],
    ],
    8 => [
        'blocks' => [['repeatable', 'posting_areas'], ['repeatable', 'mass_contacts'], ['repeatable', 'supply_routes']],
    ],
    9 => [
        'blocks' => [['repeatable', 'npa_active'], ['section', 'other_information'], ['repeatable', 'chronology']],
    ],
    10 => [
        'blocks' => [['section', 'assessment'], ['section', 'recommendation'], ['section', 'signatories']],
    ],
];
@endphp

@unless($embedded ?? false)
    @include('ib39.cdr.partials.official-header', ['printFurniture' => true])
    @include('ib39.cdr.partials.official-footer', ['printFurniture' => true])
@endunless
@if($embedded ?? false)<div class="cdr-official-embed">@endif
<div class="word-doc-container">
    @foreach($docPages as $pageNum => $pageData)
        <main class="word-page">
            <div class="page-number-tag">Page {{ $pageNum }} of {{ count($docPages) }}</div>
            @unless($pdfMode ?? false)
                @include('ib39.cdr.partials.official-header')
            @endunless

            <div class="page-content">
                @foreach($pageData['blocks'] as [$kind, $key])
                    @if($key === 'cover')
                        <div class="draft-mark {{ $isFinal ? 'final-banner' : '' }}">
                            {{ $isFinal ? 'FINAL COPY' : 'DRAFT — NOT FINAL' }}
                        </div>

                        <section class="cover">
                            <div class="unit-heading">
                                <strong>H E A D Q U A R T E R S</strong>
                                <strong>39TH INFANTRY (SMASH’EM) BATTALION, 10ID, PA</strong>
                                <span>Brgy Poblacion, Makilala, Cotabato</span>
                            </div>

                            <h1 class="cdr-main-title">CUSTODIAL DEBRIEFING REPORT (CDR)</h1>
                            <div class="cdr-doc-date">
                                ({{ data_get($content, 'report_date') ? \Carbon\Carbon::parse(data_get($content, 'report_date'))->format('d F Y') : now()->format('d F Y') }})
                            </div>

                            <div class="fr-photo-frame" data-cover-fr-photo>
                                @if($photoSource ?? null)
                                    <img src="{{ $photoSource }}" alt="FR Photo">
                                @elseif($photoVersion)
                                    <img src="{{ route(($embedded ?? false) ? 'cdr.photos.preview' : 'ib39.cdr.photos.show', $photoVersion) }}" alt="FR Photo">
                                @else
                                    <span class="fr-photo-placeholder">FR Photo</span>
                                @endif
                            </div>

                            <div class="cover-sub-row">
                                <div>{{ filled(data_get($content, 'cdr_reference')) ? data_get($content, 'cdr_reference') : '39IB/C' }}</div>
                                <div>({{ data_get($content, 'report_date') ? \Carbon\Carbon::parse(data_get($content, 'report_date'))->format('d F Y') : now()->format('d F Y') }})</div>
                            </div>
                        </section>
                    @elseif($key === 'signatories')
                        <section class="signatures">
                            <div class="signature-grid">
                                <div class="signature-item">
                                    <span class="signature-name">{{ filled(data_get($content, 'debriefer_name')) ? data_get($content, 'debriefer_name') : '—' }}</span>
                                    <span class="signature-role">Debriefer</span>
                                </div>
                                <div class="signature-item">
                                    <span class="signature-name">{{ filled(data_get($content, 'approving_officer_name')) ? data_get($content, 'approving_officer_name') : '—' }}</span>
                                    <span class="signature-role">Commanding Officer</span>
                                </div>
                            </div>
                        </section>
                    @elseif($kind === 'section')
                        @php $section = $sections[$key]; @endphp
                        <section class="document-section {{ !$section['fields'] ? 'heading-only' : '' }}" data-section-block="{{ $key }}">
                            <h2 class="section-title">{{ $section['label'] }}</h2>
                            @if($section['fields'])
                                <table class="cdr-table">
                                    <tbody>
                                        @if($key === 'personal')
                                            <tr>
                                                <td class="cell-label">Name:</td>
                                                <td>{{ filled(data_get($content, 'subject_name')) ? data_get($content, 'subject_name') : $cdr->surfacedFormerRebel->display_name }}</td>
                                            </tr>
                                            <tr>
                                                <td class="cell-label">Alias:</td>
                                                <td>{{ filled(data_get($content, 'alias')) ? data_get($content, 'alias') : '—' }}</td>
                                            </tr>
                                        @endif
                                        @foreach($section['fields'] as $fieldKey => $field)
                                            @continue(in_array($fieldKey, ['significant_information', 'white_area_information', 'projected_enemy_operations']))
                                            @php
                                                $detailFields = [
                                                    'significant_information_status' => 'significant_information',
                                                    'white_area_status' => 'white_area_information',
                                                    'projected_enemy_status' => 'projected_enemy_operations'
                                                ];
                                                $detail = $detailFields[$fieldKey] ?? null;
                                            @endphp
                                            <tr>
                                                <td class="cell-label">{{ $field['label'] }}:</td>
                                                <td>
                                                    @if($field['type'] === 'yes_na_text' && data_get($content, $fieldKey) === 'na')
                                                        N/A
                                                    @elseif($field['type'] === 'yes_na_text')
                                                        {{ filled(data_get($content, $detail)) ? data_get($content, $detail) : '—' }}
                                                    @elseif($field['type'] === 'narrative')
                                                        <div class="formatted">{!! \App\Support\Ib39CdrNarrativeFormatter::render(data_get($content, $fieldKey)) !!}</div>
                                                    @else
                                                        <span style="white-space:pre-wrap">{{ filled(data_get($content, $fieldKey)) ? data_get($content, $fieldKey) : '—' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </section>
                    @else
                        @php
                            $section = $repeatableSections[$key];
                            $rows = data_get($content, $key, []);
                            $na = isset($section['status_key']) && data_get($content, $section['status_key']) === 'na';
                        @endphp
                        <section class="document-section" data-repeatable-block="{{ $key }}">
                            <h2 class="section-title">{{ $section['label'] }}</h2>
                            @if($na)
                                <p class="section-na-text">N/A</p>
                            @else
                                <table class="cdr-table">
                                    <thead>
                                        <tr>
                                            @foreach($section['columns'] as $label)
                                                <th>{{ $label }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($rows as $row)
                                            <tr>
                                                @foreach($section['columns'] as $column => $label)
                                                    <td style="white-space:pre-wrap">{{ filled(data_get($row, $column)) ? data_get($row, $column) : '—' }}</td>
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ count($section['columns']) }}" style="text-align: center;">—</td>
                                            </tr>
                                        @endforelse
                                        @if($key === 'chronology')
                                            <tr>
                                                <td colspan="{{ count($section['columns']) }}" class="cell-end">END</td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            @endif
                        </section>
                    @endif
                @endforeach
            </div>

            @unless($pdfMode ?? false)
                @include('ib39.cdr.partials.official-footer')
            @endunless
        </main>
    @endforeach
</div>
@if($embedded ?? false)</div>@endif

@if($autoPrint && !($embedded ?? false))
    <script>
        window.addEventListener('load', function(){ window.print(); });
    </script>
@endif

</body>
</html>
@endif
