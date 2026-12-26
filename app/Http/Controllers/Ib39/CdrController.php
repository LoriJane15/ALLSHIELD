<?php

namespace App\Http\Controllers\Ib39;

use App\Enums\Ib39CdrDocumentSource;
use App\Enums\Ib39CdrStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ib39\SaveCdrDraftRequest;
use App\Http\Requests\Ib39\StartCdrProcessingRequest;
use App\Models\Ib39CdrProcessing;
use App\Services\Ib39CdrDocumentHistory;
use App\Services\Ib39CdrDocumentService;
use App\Services\Ib39CdrDraftService;
use App\Services\Ib39CdrStatusService;
use App\Services\OnlyOfficeDraftService;
use App\Services\OnlyOfficeService;
use App\Support\Ib39CdrFormSchema;
use App\Support\OfficialDocumentPdf;
use App\Support\ProcessingWorkspaceHistory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CdrController extends Controller
{
    public function show(Ib39CdrProcessing $cdr): Response|RedirectResponse
    {
        if (Gate::allows('updateDraft', $cdr)) {
            return redirect()->route('ib39.cdr.edit', $cdr);
        }

        return $this->workspace($cdr);
    }

    public function start(
        StartCdrProcessingRequest $request,
        Ib39CdrProcessing $cdr,
        Ib39CdrStatusService $statuses,
    ): RedirectResponse {
        $statuses->start($cdr, $request->user(), $request->ip(), $request->userAgent());

        return redirect()->route('ib39.cdr.edit', $cdr)->with('status', 'Custodial Debriefing Report processing started.');
    }

    public function edit(Ib39CdrProcessing $cdr): Response
    {
        Gate::authorize('updateDraft', $cdr);

        return $this->draftingWorkspace($cdr, false);
    }

    public function workspace(Ib39CdrProcessing $cdr): Response|RedirectResponse
    {
        Gate::authorize('view', $cdr);

        if (request()->user()->hasRole('39th_ib')) {
            if (Gate::allows('updateDraft', $cdr)) {
                return redirect()->route('ib39.cdr.edit', $cdr);
            }

            if ($cdr->status !== Ib39CdrStatus::Completed) {
                abort(403);
            }

            return $this->draftingWorkspace($cdr, true, false);
        }

        if ($cdr->status !== Ib39CdrStatus::Completed) {
            $cdr->loadMissing('surfacedFormerRebel.pswdoEnrollment', 'surfacedFormerRebel.japicCertificationProcessing');
            $record = $cdr->surfacedFormerRebel;
            $destination = request()->user()->hasRole('pswdo')
                ? route('pswdo.enrollments.show', $record->pswdoEnrollment)
                : route('japic.certifications.show', $record->japicCertificationProcessing);

            return redirect($destination)->with('error', 'Document is not available yet.');
        }

        return $this->draftingWorkspace($cdr, true, true);
    }

    private function draftingWorkspace(Ib39CdrProcessing $cdr, bool $readOnly, bool $viewerPreview = false): Response
    {
        $cdr = $this->loadWorkspace($cdr);
        $historyEnabled = ! $viewerPreview && app(Ib39CdrDocumentHistory::class)->enabled();
        $revisions = $historyEnabled ? $cdr->documentRevisions()->with('saver:id,name')->orderBy('version_number')->get() : collect();
        $uploadedFinalPreviewUrl = null;
        if ($viewerPreview) {
            if ($cdr->finalDocument) {
                $finalAvailable = $cdr->finalDocument->source_type === Ib39CdrDocumentSource::Generated
                    || app(Ib39CdrDocumentService::class)->isUploadedFileAvailable($cdr->finalDocument);

                $uploadedFinalPreviewUrl = $finalAvailable
                    ? route('cdr.documents.preview', ['cdr' => $cdr, 'file' => 1])
                    : ($cdr->form ? route('cdr.draft.preview', $cdr) : null);
            } elseif ($cdr->form) {
                $uploadedFinalPreviewUrl = route('cdr.draft.preview', $cdr);
            }
        }
        $backUrl = route('ib39.fr-profiles.show', $cdr->surfacedFormerRebel);
        $backLabel = 'Back to Former Rebel Profile';
        if ($viewerPreview) {
            $cdr->loadMissing('surfacedFormerRebel.japicCertificationProcessing', 'surfacedFormerRebel.pswdoEnrollment');
            $record = $cdr->surfacedFormerRebel;
            if (request()->user()->hasRole('japic') && $record->japicCertificationProcessing) {
                $backUrl = route('japic.certifications.show', $record->japicCertificationProcessing);
                $backLabel = 'Back to Certification Profile';
            } elseif (request()->user()->hasRole('pswdo') && $record->pswdoEnrollment) {
                $backUrl = route('pswdo.enrollments.show', $record->pswdoEnrollment);
                $backLabel = 'Back to Surfaced Former Rebel Profile';
            } else {
                $backUrl = url()->previous();
                $backLabel = 'Back';
            }
        }

        return $this->privateView('ib39.cdr.edit', [
            'cdr' => $cdr,
            'sections' => Ib39CdrFormSchema::sections(),
            'repeatableSections' => Ib39CdrFormSchema::repeatableSections(),
            'orderedBlocks' => Ib39CdrFormSchema::orderedBlocks(),
            'defaultContent' => Ib39CdrFormSchema::defaultContent(),
            'draft' => $viewerPreview
                ? []
                : old('content', array_replace(Ib39CdrFormSchema::defaultContent(), $cdr->form?->content ?? [])),
            'readOnly' => $readOnly,
            'viewerPreview' => $viewerPreview,
            'uploadedFinalPreviewUrl' => $uploadedFinalPreviewUrl,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
            'workspaceEvents' => ProcessingWorkspaceHistory::cdr($cdr),
            'documentRevisions' => $revisions,
            'revisionHistoryEnabled' => $historyEnabled,
        ]);
    }

    public function update(
        SaveCdrDraftRequest $request,
        Ib39CdrProcessing $cdr,
        Ib39CdrDraftService $drafts,
    ): RedirectResponse|JsonResponse {
        if ($request->ajax() && ! $request->filled('save_intent')) {
            return response()->json(['message' => 'Use Save as Draft to save your Custodial Debriefing Report changes.'], 422);
        }

        try {
            $form = $drafts->save(
                $cdr,
                $request->validatedContent(),
                $request->user(),
                $request->ip(),
                $request->userAgent(),
                $request->filled('editor_generation') ? $request->integer('editor_generation') : null,
                $request->filled('editor_revision') ? $request->integer('editor_revision') : null,
            );
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() !== 409 || $request->expectsJson()) {
                throw $exception;
            }

            return redirect()->route('ib39.cdr.edit', $cdr)->withErrors(['cdr' => $exception->getMessage()]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'saved' => true,
                'message' => 'Custodial Debriefing Report draft saved.',
                'saved_at' => now()->toIso8601String(),
                'formatted_time' => now()->format('h:i:s A'),
                'editor_generation' => $form->processing->draft_editor_generation,
                'editor_revision' => $form->currentDocumentRevision?->id ?? 0,
            ]);
        }

        return redirect()->route('ib39.cdr.edit', $cdr)->with('status', 'Custodial Debriefing Report draft saved.');
    }

    public function downloadRevision(Ib39CdrProcessing $cdr, int $revision, Ib39CdrDocumentHistory $history): StreamedResponse
    {
        abort_unless($history->enabled(), 404);
        Gate::authorize('downloadDraft', $cdr);
        $document = $cdr->documentRevisions()->findOrFail($revision);
        if ($document->state === 'final') {
            $final = $document->finalDocument;
            abort_unless($final && $final->cdr_processing_id === $cdr->id, 404);
            Gate::authorize('download', $final);
        }

        return $history->download($document);
    }

    public function preview(Ib39CdrProcessing $cdr, OnlyOfficeDraftService $drafts, Ib39CdrDocumentHistory $history, OnlyOfficeService $onlyOffice): Response|RedirectResponse
    {
        Gate::authorize('previewDraft', $cdr);
        $unavailable = 'OnlyOffice is temporarily unavailable. Your saved draft is unchanged. Please try Preview Draft again.';
        try {
            if (! $onlyOffice->isEnabled()) {
                Log::warning('CDR preview unavailable because OnlyOffice is disabled or incompletely configured.', ['cdr_id' => $cdr->id]);

                return $this->previewNotice($cdr, $unavailable);
            }
            $health = Http::connectTimeout(2)->timeout(4)->withoutRedirecting()->get($onlyOffice->documentServerUrl().'/healthcheck');
            if (! $health->successful() || trim($health->body()) !== 'true') {
                Log::warning('CDR OnlyOffice health check failed.', ['cdr_id' => $cdr->id, 'status' => $health->status()]);

                return $this->previewNotice($cdr, $unavailable);
            }
        } catch (Throwable $exception) {
            Log::warning('CDR OnlyOffice health check could not connect.', ['cdr_id' => $cdr->id, 'exception' => $exception::class]);

            return $this->previewNotice($cdr, $unavailable);
        }

        try {
            $open = function (?callable $track = null) use ($cdr, $drafts, $history): Response {
                $saved = Ib39CdrProcessing::query()->lockForUpdate()->findOrFail($cdr->id);
                Gate::authorize('previewDraft', $saved);
                $data = $this->draftDocumentData($saved);
                $user = request()->user();

                if ($track === null) {
                    $documentKey = $drafts->prepareSavedCdr($saved, $data['content'], $data['photoVersion']);

                    return $drafts->renderCdrEditor($saved, null, $documentKey, $user);
                }

                $revision = $history->latestDraft($saved);
                if (! $history->isDraftAvailable($revision, verifyChecksum: true)) {
                    if ($revision?->source === 'onlyoffice') {
                        throw new RuntimeException('The saved OnlyOffice revision is missing or damaged.');
                    }
                    $revision = $history->saveWorkspace($saved, $data['content'], $user, $track, $data['photoVersion'], preparedOnly: true);
                }

                return $drafts->renderCdrEditor($saved, $revision, $history->documentKey($saved), $user);
            };

            return $history->enabled() ? $history->transaction($open) : DB::transaction(fn () => $open());
        } catch (Throwable $exception) {
            if ($exception instanceof AuthorizationException || $exception instanceof HttpExceptionInterface) {
                throw $exception;
            }
            Log::warning('CDR preview document preparation failed.', ['cdr_id' => $cdr->id, 'exception' => $exception::class]);

            return $this->previewNotice($cdr, 'The Custodial Debriefing Report document could not be opened. Your saved draft is unchanged. Please try Preview Draft again.');
        }
    }

    private function previewNotice(Ib39CdrProcessing $cdr, string $message): RedirectResponse
    {
        return redirect()->route('ib39.cdr.edit', $cdr)->with('cdr_preview_notice', $message);
    }

    public function embeddedPreview(Ib39CdrProcessing $cdr): Response|RedirectResponse
    {
        Gate::authorize('view', $cdr);
        if (! request()->user()->hasRole('39th_ib') && $cdr->status !== Ib39CdrStatus::Completed) {
            $cdr->loadMissing('surfacedFormerRebel.pswdoEnrollment', 'surfacedFormerRebel.japicCertificationProcessing');
            $record = $cdr->surfacedFormerRebel;
            $destination = request()->user()->hasRole('pswdo')
                ? route('pswdo.enrollments.show', $record->pswdoEnrollment)
                : route('japic.certifications.show', $record->japicCertificationProcessing);

            return redirect($destination)->with('error', 'Document is not available yet.');
        }
        Gate::authorize('previewDraft', $cdr);

        return $this->document($cdr, false);
    }

    public function print(Ib39CdrProcessing $cdr): Response
    {
        Gate::authorize('printDraft', $cdr);

        return $this->document($cdr, true);
    }

    public function downloadDraft(Ib39CdrProcessing $cdr, OfficialDocumentPdf $pdf): Response
    {
        Gate::authorize('downloadDraft', $cdr);
        $data = $this->draftDocumentData($cdr);
        $photoVersion = $data['photoVersion'];
        $photoSource = null;

        if ($photoVersion !== null) {
            abort_unless(in_array($photoVersion->mime_type, ['image/jpeg', 'image/png'], true), 422, 'The saved Former Rebel photo has an unsupported format.');
            $disk = Storage::disk($photoVersion->storage_disk ?? 'local');
            if ($disk->exists($photoVersion->storage_path)) {
                $photoSource = 'data:'.$photoVersion->mime_type.';base64,'.base64_encode($disk->get($photoVersion->storage_path));
            }
        }

        $filename = Str::slug($cdr->surfacedFormerRebel->reference_number, '_').'_CDR_Draft.pdf';

        return response($pdf->render(view('ib39.cdr.document', [
            ...$data,
            'autoPrint' => false,
            'canPrint' => false,
            'embedded' => false,
            'pdfMode' => true,
            'isFinal' => false,
            'photoSource' => $photoSource,
        ])->render()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    private function document(Ib39CdrProcessing $cdr, bool $autoPrint): Response
    {
        $data = $this->draftDocumentData($cdr);

        return $this->privateView('ib39.cdr.document', [
            ...$data,
            'autoPrint' => $autoPrint,
            'canPrint' => Gate::allows('printDraft', $cdr),
            'embedded' => request()->routeIs('cdr.draft.preview'),
            'pdfMode' => false,
            'isFinal' => false,
            'backUrl' => route('ib39.cdr.edit', $cdr),
            'printUrl' => route('ib39.cdr.print', $cdr),
            'downloadUrl' => route('ib39.cdr.download', $cdr),
        ]);
    }

    private function draftDocumentData(Ib39CdrProcessing $cdr): array
    {
        $cdr->loadMissing(['surfacedFormerRebel', 'form', 'photos.currentVersion']);

        return [
            'cdr' => $cdr,
            'content' => array_replace(Ib39CdrFormSchema::defaultContent(), $cdr->form?->content ?? []),
            'sections' => Ib39CdrFormSchema::sections(),
            'repeatableSections' => Ib39CdrFormSchema::repeatableSections(),
            'orderedBlocks' => Ib39CdrFormSchema::orderedBlocks(),
            'photoVersion' => $cdr->photos->first(fn ($photo) => $photo->currentVersion !== null)?->currentVersion,
        ];
    }

    private function loadWorkspace(Ib39CdrProcessing $cdr): Ib39CdrProcessing
    {
        return $cdr->loadMissing([
            'surfacedFormerRebel',
            'form.lastEditor',
            'finalDocument.creator:id,name,role',
            'photos.currentVersion',
            'statusHistories' => fn ($query) => $query
                ->with('user:id,name,role')
                ->oldest()
                ->orderBy('id'),
            'comments' => fn ($query) => $query
                ->with('user:id,name,role,logo,gov_agency_id', 'user.govAgency:id,profile')
                ->oldest()
                ->orderBy('id'),
        ]);
    }

    private function privateView(string $view, array $data): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
