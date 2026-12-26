<?php

namespace App\Http\Controllers\Ib39;

use App\Contracts\Ib39FeaReadiness;
use App\Enums\Ib39FeaDocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ib39\IndexFeaProcessingRequest;
use App\Models\Ib39FeaDocument;
use App\Models\Ib39FeaProcessing;
use App\Services\Ib39FeaDraftSchema;
use App\Support\ProcessingWorkspaceHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FeaProcessingController extends Controller
{
    public function index(IndexFeaProcessingRequest $request, Ib39FeaReadiness $readiness): View
    {
        $filters = $request->safe()->only(['search', 'year']);
        $year = isset($filters['year']) ? (int) $filters['year'] : null;
        $search = $filters['search'] ?? null;
        $pattern = $search === null ? null : '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower($search)).'%';
        $query = Ib39FeaProcessing::query()->whereHas('surfacedFormerRebel');
        $yearExpression = match ($query->getModel()->getConnection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%Y', created_at) AS INTEGER)",
            'sqlsrv' => 'YEAR(created_at)',
            default => 'EXTRACT(YEAR FROM created_at)',
        };
        $years = (clone $query)->whereNotNull('created_at')->toBase()
            ->selectRaw($yearExpression.' AS year')->distinct()->orderByDesc('year')->pluck('year')
            ->map(fn ($value) => (int) $value)->filter(fn (int $value) => $value >= 1000 && $value <= 9998)->values()->all();

        $processings = $query
            ->when($year, fn ($query, int $year) => $query->where('created_at', '>=', $year.'-01-01')
                ->where('created_at', '<', ($year + 1).'-01-01'))
            ->when($pattern, fn ($query) => $query->whereHas('surfacedFormerRebel', fn ($profile) => $profile
                ->where(fn ($match) => $match
                    ->whereRaw("LOWER(reference_number) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(category) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(province) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('barangay', fn ($area) => $area->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('municipality', fn ($area) => $area->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])))))
            ->with([
                'surfacedFormerRebel.municipality',
                'surfacedFormerRebel.barangay',
                'documents',
            ])
            ->latest('id')
            ->paginate(20)->appends(array_filter($filters, fn ($value) => $value !== null));

        $readinessByProcessing = $processings->getCollection()->mapWithKeys(fn (Ib39FeaProcessing $processing): array => [
            $processing->id => $readiness->isReady($processing->surfacedFormerRebel),
        ]);

        return view('ib39.fea.index', compact('processings', 'readinessByProcessing', 'readiness', 'search', 'years', 'year'));
    }

    public function show(Ib39FeaProcessing $fea, Ib39FeaReadiness $readiness, Ib39FeaDraftSchema $schema): View|RedirectResponse
    {
        $readOnlyViewer = ! request()->user()->hasRole('39th_ib');
        $selectedDocument = null;
        if ($readOnlyViewer) {
            $selectedDocument = $fea->documents()->findOrFail(request()->integer('document'));
            Gate::authorize('viewUploads', [$selectedDocument, $fea]);
            if ($selectedDocument->status !== Ib39FeaDocumentStatus::Completed
                || ($selectedDocument->current_final_version_id === null
                    && (! $selectedDocument->document_type->hasDraftEditor() || $selectedDocument->draft_data === null))) {
                return redirect($this->externalProfileUrl($fea))->with('error', 'Document is not available yet.');
            }
        } else {
            Gate::authorize('view', $fea);
        }

        $fea->loadMissing([
            'surfacedFormerRebel.municipality',
            'surfacedFormerRebel.barangay',
            'surfacedFormerRebel.cancellation',
            'histories' => fn ($history) => $history->with('actor:id,name,role')->oldest()->oldest('id'),
            'comments' => fn ($query) => $query->with('user:id,name,role,logo,gov_agency_id', 'user.govAgency:id,profile')->oldest()->oldest('id'),
        ]);
        $documentRelations = [
            'histories' => fn ($history) => $history->with('actor:id,name,role')->oldest('created_at')->oldest('id'),
            'draftHistories' => fn ($history) => $history->with('actor:id,name,role')->oldest('created_at')->oldest('id'),
            'currentDraftVersion.uploader:id,name',
            'currentFinalVersion.uploader:id,name',
            'currentSupportingPhotoVersion.uploader:id,name',
            'currentSurrenderedPhotoVersion.uploader:id,name',
            'uploadHistories' => fn ($history) => $history->with('actor:id,name,role')->oldest('created_at')->oldest('id'),
        ];
        if ($selectedDocument) {
            $selectedDocument->loadMissing($documentRelations);
            $fea->setRelation('documents', collect([$selectedDocument]));
        } else {
            $fea->loadMissing(['documents' => fn ($query) => $query->with($documentRelations)->orderBy('id')]);
        }

        $isReady = $readOnlyViewer || $readiness->isReady($fea->surfacedFormerRebel);

        $draftEditors = [];
        $canProcess = [];
        $documentPreviewUrls = [];
        foreach ($fea->documents as $document) {
            $canProcess[$document->id] = ! $readOnlyViewer && Gate::allows('start', [$document, $fea]);
            if ($readOnlyViewer) {
                $final = $document->currentFinalVersion;
                $documentPreviewUrls[$document->id] = $final
                    ? [
                        'url' => route(request()->user()->hasRole('pswdo') ? 'pswdo.fea.documents.versions.preview' : 'japic.fea.documents.versions.preview', [$fea, $document, $final]),
                        'image' => str_starts_with($final->mime_type, 'image/'),
                    ]
                    : ['url' => route('fea.documents.draft.preview', [$fea, $document]), 'image' => false];
            } elseif ($document->document_type->hasDraftEditor()) {
                $draftEditors[$document->id] = [
                    'fields' => $schema->fields($document->document_type),
                    'draft' => $document->draft_data ?? $schema->initial($document->document_type, $fea->surfacedFormerRebel->display_name),
                    'editable' => Gate::allows('editDraft', [$document, $fea]),
                ];
            }
        }

        $workspaceEvents = ProcessingWorkspaceHistory::fea($fea);
        $canComment = Gate::allows('comment', $fea);
        $backUrl = route('ib39.fea.index');
        $backLabel = 'Back to Firearms, Explosives, and Ammunition Processing';
        if ($readOnlyViewer) {
            $fea->loadMissing('surfacedFormerRebel.pswdoEnrollment', 'surfacedFormerRebel.japicCertificationProcessing');
            $record = $fea->surfacedFormerRebel;
            if (request()->user()->hasRole('japic') && $record->japicCertificationProcessing) {
                $backUrl = route('japic.certifications.records.fea', $record->japicCertificationProcessing);
                $backLabel = 'Back to Firearms, Explosives, and Ammunition Documents';
            } elseif (request()->user()->hasRole('pswdo') && $record->pswdoEnrollment) {
                $backUrl = route('pswdo.enrollments.records.fea', $record->pswdoEnrollment);
                $backLabel = 'Back to Firearms, Explosives, and Ammunition Documents';
            } else {
                $backUrl = $this->externalProfileUrl($fea);
                $backLabel = 'Back to Profile';
            }
        }

        return view('ib39.fea.show', compact('fea', 'isReady', 'readiness', 'workspaceEvents', 'draftEditors', 'canProcess', 'readOnlyViewer', 'documentPreviewUrls', 'canComment', 'backUrl', 'backLabel'));
    }

    public function document(
        Ib39FeaProcessing $fea,
        Ib39FeaDocument $document,
        Ib39FeaReadiness $readiness,
        Ib39FeaDraftSchema $schema,
    ): View|RedirectResponse {
        abort_unless($document->fea_processing_id === $fea->id, 404);
        if (request()->user()->hasRole('39th_ib')) {
            Gate::authorize('viewUploads', [$document, $fea]);

            return redirect()->route('ib39.fea.show', ['fea' => $fea, 'document' => $document->id]);
        }

        request()->query->set('document', (string) $document->id);

        return $this->show($fea, $readiness, $schema);
    }

    private function externalProfileUrl(Ib39FeaProcessing $fea): string
    {
        $fea->loadMissing('surfacedFormerRebel.pswdoEnrollment', 'surfacedFormerRebel.japicCertificationProcessing');
        $record = $fea->surfacedFormerRebel;

        return request()->user()->hasRole('pswdo')
            ? route('pswdo.enrollments.show', $record->pswdoEnrollment)
            : route('japic.certifications.show', $record->japicCertificationProcessing);
    }
}
