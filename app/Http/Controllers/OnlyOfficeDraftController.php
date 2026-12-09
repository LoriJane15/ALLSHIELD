<?php

namespace App\Http\Controllers;

use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaDocumentStatus;
use App\Enums\JapicCertificationStatus;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39FeaDocument;
use App\Models\JapicCertificationProcessing;
use App\Models\PswdoEnrollment;
use App\Services\OnlyOfficeDraftService;
use App\Services\OnlyOfficeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OnlyOfficeDraftController extends Controller
{
    public function convertSource(
        Request $request,
        string $tokenId,
        OnlyOfficeDraftService $drafts,
        OnlyOfficeService $onlyOffice,
    ): StreamedResponse {
        abort_unless($onlyOffice->isEnabled(), 404);
        abort_unless(preg_match('/^[0-9a-fA-F-]{36}$/', $tokenId) === 1, 404);

        $token = $request->query('token');
        abort_unless($onlyOffice->verifyConvertSourceToken(is_string($token) ? $token : null, $tokenId), 403);

        $path = $drafts->convertTempPath($tokenId);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $tokenId.'.html', [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function file(
        Request $request,
        string $scope,
        int $entityId,
        OnlyOfficeDraftService $drafts,
        OnlyOfficeService $onlyOffice,
    ): StreamedResponse {
        abort_unless($onlyOffice->isEnabled() && $drafts->isValidScope($scope), 404);

        $token = $request->query('token');
        $claims = $onlyOffice->verifyScopedFileAccessToken(is_string($token) ? $token : null, $scope, $entityId);
        abort_unless($claims !== null, 403);

        $path = $drafts->storagePath($scope, $entityId);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $scope.'-'.$entityId.'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function callback(
        Request $request,
        string $scope,
        int $entityId,
        OnlyOfficeDraftService $drafts,
        OnlyOfficeService $onlyOffice,
    ): JsonResponse {
        if (! $onlyOffice->isEnabled() || ! $drafts->isValidScope($scope)) {
            return response()->json(['error' => 1], 404);
        }

        $payload = $onlyOffice->verifyCallbackRequest($request);
        if ($payload === null) {
            return response()->json(['error' => 1], 403);
        }

        $status = (int) ($payload['status'] ?? 0);
        if (in_array($status, [2, 6], true)) {
            if ($this->isFinalLocked($scope, $entityId)) {
                return response()->json(['error' => 1], 409);
            }

            $downloadUrl = $payload['url'] ?? null;
            if (! is_string($downloadUrl) || $downloadUrl === '') {
                return response()->json(['error' => 1], 422);
            }

            try {
                $binary = $onlyOffice->fetchEditedDocument($downloadUrl);
                $drafts->saveEditedBinary($scope, $entityId, $binary);
                if ($scope === 'ib39-cdr') {
                    $cdr = Ib39CdrProcessing::query()->find($entityId);
                    if ($cdr !== null) {
                        $actorId = isset($payload['users'][0]) && is_numeric($payload['users'][0])
                            ? (int) $payload['users'][0]
                            : null;
                        $cdr->statusHistories()->create([
                            'user_id' => $actorId,
                            'from_status' => $cdr->status,
                            'to_status' => $cdr->status,
                            'event' => 'draft_updated',
                            'remarks' => 'Edited in Word editor',
                            'delay_reason' => null,
                            'ip_address' => $request->ip(),
                            'user_agent' => $request->userAgent() ? mb_substr((string) $request->userAgent(), 0, 1000) : null,
                        ]);
                    }
                }
            } catch (Throwable $exception) {
                Log::warning('ONLYOFFICE scoped draft callback save failed.', [
                    'scope' => $scope,
                    'entity_id' => $entityId,
                    'status' => $status,
                    'message' => $exception->getMessage(),
                ]);

                return response()->json(['error' => 1], 500);
            }
        }

        return response()->json(['error' => 0]);
    }

    public function downloadDocx(
        string $scope,
        int $entityId,
        OnlyOfficeDraftService $drafts,
    ): StreamedResponse {
        abort_unless($drafts->isValidScope($scope), 404);
        $this->authorizeView($scope, $entityId);

        $path = $drafts->storagePath($scope, $entityId);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $scope.'-'.$entityId.'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function regenerateDocx(
        string $scope,
        int $entityId,
        OnlyOfficeDraftService $drafts,
    ): RedirectResponse {
        abort_unless($drafts->isValidScope($scope), 404);
        $previewUrl = $this->authorizeEditAndPreviewUrl($scope, $entityId);

        Storage::disk('local')->delete([
            $drafts->storagePath($scope, $entityId),
            $drafts->metaPath($scope, $entityId),
            $drafts->pendingPath($scope, $entityId),
        ]);

        return redirect($previewUrl)
            ->with('status', 'Draft .docx was regenerated from the structured form fields.');
    }

    public function pollConvert(
        string $scope,
        int $entityId,
        OnlyOfficeDraftService $drafts,
    ): JsonResponse {
        abort_unless($drafts->isValidScope($scope), 404);
        $this->authorizeView($scope, $entityId);

        try {
            return response()->json($drafts->pollAsyncConversion($scope, $entityId));
        } catch (Throwable $exception) {
            Log::warning('ONLYOFFICE async conversion poll failed.', [
                'scope' => $scope,
                'entity_id' => $entityId,
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'ready' => false,
                'error' => $exception->getMessage(),
            ], 500);
        }
    }

    private function authorizeView(string $scope, int $entityId): void
    {
        match ($scope) {
            'pswdo-initial-interview', 'pswdo-profiling-interview', 'pswdo-endorsement-letter' => Gate::authorize('view', PswdoEnrollment::query()->findOrFail($entityId)),
            'ib39-cdr' => (function () use ($entityId): void {
                $cdr = Ib39CdrProcessing::query()->findOrFail($entityId);
                Gate::authorize('view', $cdr);
                Gate::authorize('previewDraft', $cdr);
            })(),
            'ib39-fea' => (function () use ($entityId): void {
                $document = Ib39FeaDocument::query()->with('processing')->findOrFail($entityId);
                Gate::authorize('viewDraft', [$document, $document->processing]);
            })(),
            'japic-certification' => (function () use ($entityId): void {
                $processing = JapicCertificationProcessing::query()->findOrFail($entityId);
                Gate::authorize('viewDocument', $processing);
                Gate::authorize('previewDraft', $processing);
            })(),
            default => abort(404),
        };
    }

    private function authorizeEditAndPreviewUrl(string $scope, int $entityId): string
    {
        return match ($scope) {
            'pswdo-initial-interview' => (function () use ($entityId): string {
                $enrollment = PswdoEnrollment::query()->findOrFail($entityId);
                Gate::authorize('editDraft', [$enrollment, PswdoEnrollmentDocumentType::InitialInterviewForm]);

                return route('pswdo.enrollments.initial-interview-draft.preview', $enrollment);
            })(),
            'pswdo-profiling-interview' => (function () use ($entityId): string {
                $enrollment = PswdoEnrollment::query()->findOrFail($entityId);
                Gate::authorize('editDraft', [$enrollment, PswdoEnrollmentDocumentType::ProfilingInterviewForm]);

                return route('pswdo.enrollments.profiling-interview-draft.preview', $enrollment);
            })(),
            'pswdo-endorsement-letter' => (function () use ($entityId): string {
                $enrollment = PswdoEnrollment::query()->findOrFail($entityId);
                Gate::authorize('editDraft', [$enrollment, PswdoEnrollmentDocumentType::EndorsementLetter]);

                return route('pswdo.enrollments.endorsement-letter-draft.preview', $enrollment);
            })(),
            'ib39-cdr' => (function () use ($entityId): string {
                $cdr = Ib39CdrProcessing::query()->findOrFail($entityId);
                Gate::authorize('updateDraft', $cdr);

                return route('ib39.cdr.preview', $cdr);
            })(),
            'ib39-fea' => (function () use ($entityId): string {
                $document = Ib39FeaDocument::query()->with('processing')->findOrFail($entityId);
                Gate::authorize('editDraft', [$document, $document->processing]);

                return route('ib39.fea.documents.draft.preview', [$document->processing, $document]);
            })(),
            'japic-certification' => (function () use ($entityId): string {
                $processing = JapicCertificationProcessing::query()->findOrFail($entityId);
                Gate::authorize('editDraft', $processing);

                return route('japic.certifications.preview', $processing);
            })(),
            default => abort(404),
        };
    }

    private function isFinalLocked(string $scope, int $entityId): bool
    {
        return match ($scope) {
            'pswdo-initial-interview' => $this->isPswdoDocumentFinal($entityId, PswdoEnrollmentDocumentType::InitialInterviewForm),
            'pswdo-profiling-interview' => $this->isPswdoDocumentFinal($entityId, PswdoEnrollmentDocumentType::ProfilingInterviewForm),
            'pswdo-endorsement-letter' => $this->isPswdoDocumentFinal($entityId, PswdoEnrollmentDocumentType::EndorsementLetter),
            'ib39-cdr' => ! Ib39CdrProcessing::query()
                ->whereKey($entityId)
                ->whereHas('surfacedFormerRebel', fn ($query) => $query->whereDoesntHave('cancellation'))
                ->exists(),
            'ib39-fea' => Ib39FeaDocument::query()->whereKey($entityId)->value('status') === Ib39FeaDocumentStatus::Completed,
            'japic-certification' => JapicCertificationProcessing::query()->whereKey($entityId)->value('status') === JapicCertificationStatus::Completed,
            default => true,
        };
    }

    private function isPswdoDocumentFinal(int $enrollmentId, PswdoEnrollmentDocumentType $type): bool
    {
        $enrollment = PswdoEnrollment::query()->with('documents')->find($enrollmentId);
        if (! $enrollment) {
            return true;
        }

        return $enrollment->documents->contains(
            fn ($document): bool => $document->document_type === $type && $document->isConfirmedFinal()
        );
    }
}
