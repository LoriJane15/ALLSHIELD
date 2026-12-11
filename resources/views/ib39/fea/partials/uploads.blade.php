@php
    $primary = $document->currentDraftVersion;
    $final = $document->currentFinalVersion;
    $canUploadFinal = auth()->user()->can('uploadFinal', [$document, $fea]);
@endphp
@if($final || $primary || $canUploadFinal)
<div class="fea-upload-actions" aria-label="{{ $document->document_type->label() }} file actions">
<h3 class="fea-title mt-4">{{ $final ? 'Uploaded Final File' : 'Upload Final '.$document->document_type->label() }}</h3>
<section class="compact-upload" aria-label="{{ $document->document_type->label() }} upload controls">
    @if($final)
        <div class="current-upload"><strong>Final version {{ $final->version_number }}</strong><span>{{ $final->original_filename }} · {{ $final->created_at->format('F d, Y · h:i A') }} · {{ $final->uploader?->name ?? 'User unavailable' }}</span></div>
        <a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="{{ route('ib39.fea.documents.versions.preview', [$fea, $document, $final]) }}">View Uploaded File</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('ib39.fea.documents.versions.download', [$fea, $document, $final]) }}">Download Final</a>
    @elseif($canUploadFinal)
        @php($maxFileKib = \App\Http\Requests\Ib39\UploadFeaFinalFileRequest::MAX_FILE_KIB)
        <form method="POST" enctype="multipart/form-data" action="{{ route('ib39.fea.documents.final-versions.store', [$fea, $document]) }}" class="compact-upload-row d-flex flex-wrap align-items-center">@csrf
            <label for="final-file-{{ $document->id }}">Upload Final {{ $document->document_type->label() }}</label>
            <input id="final-file-{{ $document->id }}" class="form-control-file" type="file" name="file" accept=".pdf,application/pdf"
                   data-fea-max-file-mib="{{ $maxFileKib / 1024 }}" aria-describedby="final-file-limit-{{ $document->id }}" required>
            <small id="final-file-limit-{{ $document->id }}" class="text-muted">Maximum file size: {{ $maxFileKib / 1024 }} MB.</small>
            <button class="btn btn-sm btn-primary" type="submit">Upload Final {{ $document->document_type->label() }}</button>
        </form>
    @endif
    @if(!$final && $primary)
        <div class="current-upload"><strong>Current: Version {{ $primary->version_number }}</strong><span>{{ $primary->original_filename }} · {{ $primary->mime_type }} · {{ number_format($primary->size_bytes / 1024, 1) }} KiB · {{ $primary->created_at->format('F d, Y · h:i A') }} · {{ $primary->uploader?->name ?? 'User unavailable' }}</span></div>
        <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="{{ route('ib39.fea.documents.versions.preview', [$fea, $document, $primary]) }}">Preview Draft</a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('ib39.fea.documents.versions.download', [$fea, $document, $primary]) }}">Download Draft</a>
    @endif
</section>
</div>
@endif
