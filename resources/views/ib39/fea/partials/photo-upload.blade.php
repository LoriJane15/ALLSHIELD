@php
    $final = $document->currentFinalVersion;
    $draftPhoto = $document->currentDraftVersion;
    $photo = $final ?? $draftPhoto;
    $canUploadFinal = auth()->user()->can('uploadFinal', [$document, $fea]);
    $canUploadDraft = !$final && auth()->user()->can('uploadDraft', [$document, $fea]);
    $maxMib = \App\Http\Requests\Ib39\UploadFeaFinalFileRequest::MAX_FILE_KIB / 1024;
@endphp

<section class="fea-photo-upload" aria-label="Photo uploads">
    @if($photo)
        <figure class="fea-photo-card">
            <a class="fea-photo-image" href="{{ route('ib39.fea.documents.versions.preview', [$fea, $document, $photo]) }}"
               target="_blank" rel="noopener" aria-label="Open full-size {{ $final ? 'final' : 'draft' }} photograph">
                <img class="fea-photo-preview" src="{{ route('ib39.fea.documents.versions.preview', [$fea, $document, $photo]) }}"
                     alt="{{ $document->document_type->label() }}">
            </a>
            <figcaption class="fea-photo-caption">
                <div class="fea-photo-file">
                    <strong>{{ $final ? 'Final photo' : 'Draft photo' }} · Version {{ $photo->version_number }}</strong>
                    <span>{{ $photo->original_filename }}</span>
                    <small class="text-muted">{{ $photo->created_at->format('M j, Y · g:i A') }}</small>
                </div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('ib39.fea.documents.versions.download', [$fea, $document, $photo]) }}">Download photo</a>
            </figcaption>
        </figure>
    @elseif(!$canUploadFinal && !$canUploadDraft)
        <p class="text-muted mb-0">No photo uploaded.</p>
    @endif

    @if($canUploadFinal || $canUploadDraft)
        <div class="fea-photo-controls">
            <p class="small text-muted mb-0" id="photo-limit-{{ $document->id }}">JPEG or PNG, up to {{ $maxMib }} MB.</p>
            @if($canUploadFinal)
                <form class="fea-photo-form" method="POST" enctype="multipart/form-data" action="{{ route('ib39.fea.documents.final-versions.store', [$fea, $document]) }}">
                    @csrf
                    <div class="fea-photo-field">
                        <label for="final-file-{{ $document->id }}">Final photo</label>
                        <input class="form-control-file" id="final-file-{{ $document->id }}" type="file" name="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                               aria-describedby="photo-limit-{{ $document->id }}" data-fea-max-file-mib="{{ $maxMib }}" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Upload final photo</button>
                </form>
            @endif

            @if($canUploadDraft)
                <details class="fea-photo-draft" @unless($canUploadFinal) open @endunless>
                    <summary>{{ $draftPhoto ? 'Replace draft photo' : 'Save a draft photo' }}</summary>
                    <form class="fea-photo-form" method="POST" enctype="multipart/form-data" action="{{ route('ib39.fea.documents.versions.store', [$fea, $document]) }}">
                        @csrf
                        @if($draftPhoto)
                            <input type="hidden" name="expected_current_version_id" value="{{ $draftPhoto->id }}">
                        @endif
                        <div class="fea-photo-field">
                            <label for="draft-file-{{ $document->id }}">Draft photo</label>
                            <input class="form-control-file" id="draft-file-{{ $document->id }}" type="file" name="file" accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                                   aria-describedby="photo-limit-{{ $document->id }}" data-fea-max-file-mib="{{ $maxMib }}" required>
                        </div>
                        @if($draftPhoto)
                            <div class="fea-photo-field">
                                <label for="replacement-reason-{{ $document->id }}">Reason for replacement</label>
                                <textarea class="form-control" id="replacement-reason-{{ $document->id }}" name="replacement_reason" rows="2" maxlength="2000" required></textarea>
                            </div>
                        @endif
                        <button class="btn btn-outline-primary" type="submit">Save draft</button>
                    </form>
                </details>
            @endif
        </div>
    @endif
</section>
