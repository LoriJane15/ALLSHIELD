<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>{{ isset($uploadedVersion) ? 'Uploaded Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification' : 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification Draft' }}</title>
<style>
    @page{size:A4 portrait;margin:0}
    * { box-sizing: border-box; }
    body {
        margin: 0;
        background: #eef2f7;
        color: #111;
        font-family: Arial, Helvetica, sans-serif;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .toolbar {
        width: 210mm;
        margin: 14px auto;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
    }
    .toolbar a,
    .toolbar button {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #002858;
        font-family: inherit;
    }
    .toolbar button {
        background: #002858;
        border-color: #002858;
        color: #ffffff;
    }
    .toolbar a:hover {
        background: #eef4fc;
        border-color: #0b4da2;
    }
    .toolbar button:hover {
        background: #0b4da2;
        border-color: #0b4da2;
    }
    .sheet {
        position: relative;
        width: 210mm;
        min-height: 297mm;
        margin: 0 auto 20px;
        background: #ffffff;
        padding: 16mm 20mm 16mm;
        font-size: 10.2pt;
        line-height: 1.48;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.12);
    }
    .committee {
        display: grid;
        grid-template-columns: 16mm minmax(0, 96mm) 16mm;
        justify-content: center;
        align-items: center;
        gap: 5mm;
        text-align: center;
        font-weight: 700;
        font-size: 11pt;
        line-height: 1.25;
        letter-spacing: 0.02em;
    }
    .emblem-placeholder {
        width: 15mm;
        height: 15mm;
        border: 1px dashed #64748b;
        border-radius: 50%;
        font-size: 5.5pt;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        line-height: 1.15;
    }
    .headquarters {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12mm;
        text-align: center;
        font-size: 8.6pt;
        line-height: 1.3;
        margin-top: 3.5mm;
        padding-bottom: 3.5mm;
        border-bottom: 1.5px solid #111;
    }
    .title {
        text-align: center;
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: 3px;
        letter-spacing: 6px;
        font-size: 14.5pt;
        margin: 6mm 0 5mm;
    }
    .document-intro {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 36mm;
        gap: 8mm;
        align-items: start;
        margin-bottom: 5mm;
        break-inside: avoid;
    }
    .meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6mm;
        line-height: 1.55;
        padding-top: 2mm;
    }
    .meta .control-number strong,
    .meta .date strong {
        font-size: 9.5pt;
    }
    .meta .date {
        text-align: left;
    }
    .photo {
        width: 35mm;
        height: 43mm;
        border: 1px solid #111;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-size: 8pt;
        color: #475569;
        overflow: hidden;
        background: #fafafa;
    }
    .photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .narrative {
        text-align: justify;
        text-indent: 12mm;
        margin: 0 0 4.5mm;
        line-height: 1.62;
        orphans: 3;
        widows: 3;
    }
    .purpose {
        text-align: justify;
        text-indent: 12mm;
        margin: 0 0 6mm;
        line-height: 1.62;
        orphans: 3;
        widows: 3;
    }
    .signatory-group {
        break-inside: avoid;
        page-break-inside: avoid;
        margin-top: 5mm;
    }
    .label {
        font-weight: 700;
        font-size: 9.8pt;
        letter-spacing: 0.03em;
        margin-bottom: 1.5mm;
    }
    .personnel {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    .person {
        vertical-align: bottom;
        padding: 9mm 0 0;
    }
    .person:first-child {
        width: 56%;
        padding-right: 4mm;
    }
    .person .signature-name {
        font-weight: 700;
        text-decoration: underline;
        overflow-wrap: break-word;
        font-size: 9.8pt;
    }
    .person .signature-rank {
        font-weight: 400;
        overflow-wrap: break-word;
    }
    .copies {
        font-size: 8.5pt;
        line-height: 1.38;
        margin-top: 9mm;
        padding-top: 3mm;
        border-top: 1px solid #cbd5e1;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .copies strong {
        display: block;
        margin-bottom: 1mm;
    }
    .uploaded-document {
        display: block;
        width: min(1200px, calc(100% - 24px));
        height: calc(100vh - 78px);
        margin: 0 auto 12px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
    }
    @media print {
        body { background: #fff; }
        .toolbar { display: none; }
        .sheet { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; }
        .uploaded-document { width: 100%; height: 100vh; margin: 0; border: 0; border-radius: 0; }
    }
    @media (max-width: 800px) {
        .toolbar, .sheet { width: 100%; }
        .sheet { padding: 10mm; }
        .document-intro { grid-template-columns: 1fr; }
        .photo { margin: 0 auto; }
        .meta { grid-template-columns: 1fr; }
    }
    @if($pdfMode ?? false)
        body { background: #fff; }
        .sheet { width: auto; min-height: 0; }
        .committee, .headquarters { display: table; table-layout: fixed; width: 100%; }
        .committee > div, .headquarters > div { display: table-cell; vertical-align: middle; }
        .committee > .emblem-slot { width: 25%; }
        .emblem-placeholder { display: block; margin: 0 auto; padding-top: 4mm; }
        .document-intro { min-height: 43mm; }
        .meta { float: left; width: 65%; }
        .photo { float: right; }
    @endif
</style>
</head>
<body>
@if(isset($uploadedVersion))
<div class="toolbar"><a href="{{ $backUrl }}">Back</a><button type="button" onclick="document.querySelector('.uploaded-document').contentWindow.print()">Print</button><a href="{{ $downloadUrl }}">Download</a></div>
<iframe class="uploaded-document" src="{{ $previewFileUrl }}#toolbar=0&amp;navpanes=0" title="Actual uploaded Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification"></iframe>
@else
@php
    $certificate = $payload['certificate'];
    $narrative = $certificate['narrative_values'];
    $controlNumber = trim((string) ($certificate['control_number'] ?? ''));
    $dateIssued = filled($certificate['date_issued'] ?? null) ? \Carbon\Carbon::parse($certificate['date_issued'])->format('d F Y') : '________________';
    $surrenderedOn = filled($narrative['surrendered_on'] ?? null) ? \Carbon\Carbon::parse($narrative['surrendered_on'])->format('d F Y') : '________________';
@endphp
@unless($printMode || ($embedded ?? false))
<div class="toolbar"><a href="{{ route('japic.certifications.workspace', $processing) }}">Back to Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification</a><button type="button" onclick="window.print()">Print</button><a href="{{ route('japic.certifications.preview', ['japicCertificationProcessing' => $processing, 'download' => 1]) }}">Download</a></div>
@endunless
<main class="sheet">
    <header>
        <div class="committee">
            <div class="emblem-slot"><div class="emblem-placeholder" aria-label="Left official emblem placeholder">Emblem<br>pending</div></div>
            <div>JOINT AFP-PNP<br>INTELLIGENCE COMMITTEE</div>
            <div class="emblem-slot"><div class="emblem-placeholder" aria-label="Right official emblem placeholder">Emblem<br>pending</div></div>
        </div>
        <div class="headquarters">
            <div><strong>GENERAL HEADQUARTERS<br>ARMED FORCES OF THE PHILIPPINES</strong><br>Camp General Emilio Aguinaldo<br>Quezon City</div>
            <div><strong>NATIONAL HEADQUARTERS<br>PHILIPPINE NATIONAL POLICE</strong><br>Camp Brigadier General Rafael Crame<br>Quezon City</div>
        </div>
        <div class="title">CERTIFICATION</div>
    </header>

    <div class="document-intro">
        <div class="meta">
            <div class="control-number"><strong>Control Number:</strong><br><span>{{ filled($controlNumber) ? $controlNumber : '________________' }}</span></div>
            <div class="date"><strong>Date Issued:</strong><br><span>{{ $dateIssued }}</span></div>
        </div>
        <div class="photo">@if($photoDataUri)<img src="{{ $photoDataUri }}" alt="Selected certification photograph">@else Photograph unavailable @endif</div>
    </div>

    <p class="narrative"><strong>THIS IS TO CERTIFY THAT</strong> {{ $narrative['fr_name'] ?: '________________' }}, residing in {{ $narrative['residence'] ?: '________________' }}, is a former {{ $narrative['former_organization_or_category'] ?: '________________' }}, operating in the area/s of {{ $narrative['areas_of_operation'] ?: '________________' }}. {{ $wording['affiliation_subject'] }} started {{ $wording['possessive'] }} affiliation with the {{ $narrative['affiliated_organization'] ?: '________________' }}@if(filled($affiliationPeriod)) during {{ $affiliationPeriod }}@endif and surrendered to {{ $narrative['surrendered_to'] ?: '________________' }} on {{ $surrenderedOn }} at {{ $narrative['surrendered_at'] ?: '________________' }}.</p>

    <p class="purpose">{{ $wording['purpose'] }}</p>

    @foreach(['prepared_by' => 'PREPARED BY:', 'attested_by' => 'ATTESTED BY:'] as $section => $heading)
        <section class="signatory-group">
            <div class="label">{{ $heading }}</div>
            <table class="personnel" role="presentation">
                @foreach(array_chunk($certificate[$section] ?: [[]], 2) as $people)
                    <tr>
                        @foreach(array_pad($people, 2, []) as $person)
                            <td class="person">
                                <div class="signature-name">{{ mb_strtoupper(trim($person['full_name'] ?? '')) }}</div>
                                <div class="signature-rank">{{ $person['rank'] ?? '' }}</div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        </section>
    @endforeach

    <div class="copies">
        <strong>Copy Furnished:</strong>
        @foreach($copyFurnished as $line){{ $line }}@if(!$loop->last)<br>@endif @endforeach
    </div>
</main>
@if($printMode)<script>window.addEventListener('load', () => window.print())</script>@endif
@endif
</body>
</html>
