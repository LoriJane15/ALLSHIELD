<?php

namespace App\Services;

use App\Models\Ib39CdrDocumentRevision;
use App\Models\Ib39CdrFinalDocument;
use App\Models\Ib39CdrPhotoVersion;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39CdrStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class Ib39CdrDocumentHistory
{
    public const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public const PREPARED_SOURCE = 'workspace_preview';

    public function __construct(private readonly CdrDraftDocxService $docx) {}

    public function enabled(): bool
    {
        return filled(config('filesystems.cdr_disk'));
    }

    public function uploadDisk(): string
    {
        if (! $this->enabled()) {
            return 'local';
        }

        $disk = (string) config('filesystems.cdr_disk');
        if (config('filesystems.disks.'.$disk.'.driver') !== 's3') {
            throw new RuntimeException('CDR shared storage requires a configured private S3 disk.');
        }

        return $disk;
    }

    public function transaction(callable $callback): mixed
    {
        $objects = [];
        try {
            return DB::transaction(function () use ($callback, &$objects): mixed {
                return $callback(function (string $disk, string $path) use (&$objects): void {
                    $objects[] = [$disk, $path];
                });
            });
        } catch (Throwable $exception) {
            foreach ($objects as [$disk, $path]) {
                try {
                    Storage::disk($disk)->delete($path);
                } catch (Throwable) {
                    Log::warning('Unable to clean up an uncommitted CDR storage object.');
                }
            }

            throw $exception;
        }
    }

    public function latestDraft(Ib39CdrProcessing $cdr): ?Ib39CdrDocumentRevision
    {
        return $cdr->documentRevisions()->where('state', 'draft')->orderByDesc('version_number')->first();
    }

    public function saveWorkspace(
        Ib39CdrProcessing $cdr,
        array $content,
        User $actor,
        callable $track,
        ?Ib39CdrPhotoVersion $photo = null,
        bool $preparedOnly = false,
    ): Ib39CdrDocumentRevision {
        $photo ??= $cdr->photos()->with('currentVersion')->first()?->currentVersion;
        $binary = $this->docx->buildDocxBinary($cdr, $content, $photo);
        $this->validateDocx($binary);
        $revision = $this->storeDraft($cdr, $binary, $preparedOnly ? self::PREPARED_SOURCE : 'workspace', $actor, $track, photoVersionId: $photo?->id);
        $cdr->increment('draft_editor_generation');

        return $revision;
    }

    public function isDraftAvailable(?Ib39CdrDocumentRevision $revision, bool $verifyChecksum = false): bool
    {
        if ($revision === null || $revision->storage_disk !== $this->uploadDisk()) {
            return false;
        }
        $disk = Storage::disk($revision->storage_disk);
        if (! $disk->exists($revision->storage_path)) {
            return false;
        }
        if (! $verifyChecksum) {
            return true;
        }

        $binary = $disk->get($revision->storage_path);

        return is_string($binary) && hash_equals($revision->sha256, hash('sha256', $binary));
    }

    public function editorSourcePath(Ib39CdrProcessing $cdr): string
    {
        return sprintf('ib39/cdr/%d/editor-source.docx', $cdr->id);
    }

    public function saveWorkspacePhoto(Ib39CdrProcessing $cdr, Ib39CdrPhotoVersion $photo, User $actor, callable $track): Ib39CdrDocumentRevision
    {
        $current = $this->latestDraft($cdr);
        if ($current && ($current->source === 'onlyoffice' || $current->photo_version_id !== null)) {
            $replacement = $this->docx->replacePhotoInDocxBinary(Storage::disk($current->storage_disk)->get($current->storage_path), $photo);
            if ($replacement !== null) {
                $revision = $this->storeDraft($cdr, $replacement, 'workspace', $actor, $track, photoVersionId: $photo->id);
                $cdr->increment('draft_editor_generation');

                return $revision;
            }
        }

        return $this->saveWorkspace($cdr, $cdr->form()->firstOrFail()->content ?? [], $actor, $track, $photo);
    }

    public function recordFinal(Ib39CdrProcessing $cdr, Ib39CdrFinalDocument $document): void
    {
        $cdr->documentRevisions()->create([
            'version_number' => $this->nextNumber($cdr),
            'source' => 'workspace', 'state' => 'final',
            'storage_disk' => $document->storage_disk, 'storage_path' => $document->storage_path,
            'original_filename' => $document->original_filename, 'mime_type' => $document->mime_type,
            'size_bytes' => $document->size_bytes, 'sha256' => $document->sha256,
            'saved_by' => $document->created_by, 'final_document_id' => $document->id,
        ]);
        $cdr->increment('draft_editor_generation');
    }

    public function documentKey(Ib39CdrProcessing $cdr): string
    {
        return $this->keyFor($cdr->id, (int) $cdr->draft_editor_generation);
    }

    public function isKeyFor(Ib39CdrProcessing $cdr, string $key): bool
    {
        return preg_match('/\Aib39-cdr-\d+-(\d+)-[a-f0-9]{32}\z/', $key, $matches) === 1
            && hash_equals($this->keyFor($cdr->id, (int) $matches[1]), $key);
    }

    public function saveOnlyOffice(
        Ib39CdrProcessing $cdr,
        OnlyOfficeService $onlyOffice,
        array $payload,
        string $legacyPath,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): void {
        $key = $payload['key'] ?? null;
        abort_unless(is_string($key) && $this->isKeyFor($cdr, $key), 403);
        $url = $payload['url'];
        $fingerprint = hash('sha256', $key."\n".$url);
        $sessionClosed = (int) $payload['status'] === 2;

        $actorId = $payload['users'][0] ?? null;
        $actor = (is_int($actorId) || (is_string($actorId) && ctype_digit($actorId))) ? User::find($actorId) : null;
        abort_unless($actor && Gate::forUser($actor)->allows('updateDraft', $cdr), 403);
        $this->transaction(function (callable $track) use ($cdr, $key, $onlyOffice, $url, $fingerprint, $actor, $sessionClosed, $legacyPath, $ipAddress, $userAgent): void {
            $locked = Ib39CdrProcessing::query()->lockForUpdate()->findOrFail($cdr->id);
            $activeActor = $actor->fresh();
            abort_unless($activeActor && Gate::forUser($activeActor)->allows('updateDraft', $locked), 403);
            $currentKey = hash_equals($this->documentKey($locked), $key);
            if ($locked->documentRevisions()->where('callback_fingerprint', $fingerprint)->exists()) {
                if ($sessionClosed && $currentKey) {
                    $locked->increment('draft_editor_generation');
                }

                return;
            }

            $binary = $onlyOffice->fetchEditedDocument($url, allowRedirects: false);
            $this->validateDocx($binary);
            $current = $this->latestDraft($locked);
            $sameBytes = $current !== null && hash_equals($current->sha256, hash('sha256', $binary));
            if ($current === null) {
                $disk = Storage::disk($this->uploadDisk());
                $sourcePath = $this->editorSourcePath($locked);
                $baseline = $disk->exists($sourcePath)
                    ? $disk->get($sourcePath)
                    : Storage::disk('local')->get($legacyPath);
                $sameBytes = is_string($baseline) && hash_equals(hash('sha256', $baseline), hash('sha256', $binary));
            }
            if (! $currentKey) {
                abort_unless($sameBytes, 409);

                return;
            }
            if (! $sameBytes) {
                $revision = $this->storeDraft($locked, $binary, 'onlyoffice', $actor, $track, $fingerprint, $current?->photo_version_id);
                $locked->statusHistories()->create([
                    'user_id' => $actor->id,
                    'from_status' => $locked->status,
                    'to_status' => $locked->status,
                    'event' => 'draft_updated',
                    'remarks' => Ib39CdrStatusHistory::draftRemarks([Ib39CdrStatusHistory::ONLYOFFICE_SUMMARY], 'onlyoffice', $revision->version_number),
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                ]);
            }
            if ($sessionClosed) {
                $locked->increment('draft_editor_generation');
            }
        });
    }

    public function saveLegacyOnlyOffice(
        int $cdrId,
        OnlyOfficeDraftService $drafts,
        OnlyOfficeService $onlyOffice,
        array $payload,
        ?string $ipAddress,
        ?string $userAgent,
    ): void {
        $scope = 'ib39-cdr';
        $key = $payload['key'] ?? null;
        abort_unless(is_string($key) && preg_match('/\Aib39-cdr-'.$cdrId.'-v\d+-(?:[a-f0-9]{12}|init)\z/', $key), 403);
        $url = $payload['url'];
        $receipt = hash('sha256', $key."\n".$url);
        $disk = Storage::disk('local');
        $path = $drafts->storagePath($scope, $cdrId);
        $metaPath = $drafts->metaPath($scope, $cdrId);
        $original = [];

        try {
            DB::transaction(function () use ($cdrId, $drafts, $onlyOffice, $payload, $ipAddress, $userAgent, $scope, $url, $receipt, $disk, $path, $metaPath, &$original): void {
                $cdr = Ib39CdrProcessing::query()->lockForUpdate()->findOrFail($cdrId);
                $actorId = $payload['users'][0] ?? null;
                $actor = (is_int($actorId) || (is_string($actorId) && ctype_digit($actorId))) ? User::find($actorId) : null;
                abort_unless($actor && Gate::forUser($actor)->allows('updateDraft', $cdr), 403);
                if ($cdr->statusHistories()->where('event', 'draft_updated')->where('remarks', 'like', '%"receipt":"'.$receipt.'"%')->exists()) {
                    return;
                }
                abort_unless($drafts->isCurrentLocalCdrKey($cdrId, $payload['key']), 409);

                $binary = $onlyOffice->fetchEditedDocument($url, allowRedirects: false);
                $this->validateDocx($binary);
                $previous = $disk->get($path);
                if (is_string($previous) && hash_equals(hash('sha256', $previous), hash('sha256', $binary))) {
                    return;
                }

                $original = [$path => $previous, $metaPath => $disk->get($metaPath)];
                $drafts->saveEditedBinary($scope, $cdrId, $binary, (int) $payload['status'] === 6 ? $payload['key'] : null);
                if (($drafts->readMeta($scope, $cdrId)['sha256'] ?? null) !== hash('sha256', $binary)) {
                    throw new RuntimeException('Unable to save the CDR editor metadata.');
                }
                $cdr->statusHistories()->create([
                    'user_id' => $actor->id,
                    'from_status' => $cdr->status,
                    'to_status' => $cdr->status,
                    'event' => 'draft_updated',
                    'remarks' => Ib39CdrStatusHistory::draftRemarks([Ib39CdrStatusHistory::ONLYOFFICE_SUMMARY], 'onlyoffice', receipt: $receipt),
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($original as $file => $contents) {
                $restored = $contents === null ? $disk->delete($file) : $disk->put($file, $contents);
                if (! $restored) {
                    Log::warning('Unable to restore the previous CDR editor file.');
                }
            }

            throw $exception;
        }
    }

    public function download(Ib39CdrDocumentRevision $revision, string $disposition = 'attachment'): StreamedResponse
    {
        $disk = Storage::disk($revision->storage_disk);
        abort_unless($disk->exists($revision->storage_path), 404);

        return $disk->response($revision->storage_path, $revision->original_filename, [
            'Content-Type' => $revision->mime_type,
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }

    private function storeDraft(Ib39CdrProcessing $cdr, string $binary, string $source, User $actor, callable $track, ?string $fingerprint = null, ?int $photoVersionId = null): Ib39CdrDocumentRevision
    {
        $disk = $this->uploadDisk();
        $path = sprintf('ib39/cdr/%d/draft-versions/%s.docx', $cdr->id, Str::uuid());
        $track($disk, $path);
        if (! Storage::disk($disk)->put($path, $binary, ['ContentType' => self::DOCX])) {
            throw new RuntimeException('The CDR revision could not be stored.');
        }

        return $cdr->documentRevisions()->create([
            'version_number' => $this->nextNumber($cdr), 'source' => $source, 'state' => 'draft',
            'storage_disk' => $disk, 'storage_path' => $path, 'original_filename' => 'CDR-draft.docx',
            'mime_type' => self::DOCX, 'size_bytes' => strlen($binary), 'sha256' => hash('sha256', $binary),
            'saved_by' => $actor->id, 'callback_fingerprint' => $fingerprint, 'photo_version_id' => $photoVersionId,
        ]);
    }

    private function nextNumber(Ib39CdrProcessing $cdr): int
    {
        return (int) $cdr->documentRevisions()->max('version_number') + 1;
    }

    private function validateDocx(string $binary): void
    {
        if (strlen($binary) > 20 * 1024 * 1024 || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('Invalid CDR Word document.');
        }
        $path = tempnam(sys_get_temp_dir(), 'cdr');
        if ($path === false) {
            throw new RuntimeException('Unable to validate the edited CDR.');
        }
        try {
            $zip = new ZipArchive;
            if (file_put_contents($path, $binary) !== strlen($binary) || $zip->open($path, ZipArchive::CHECKCONS) !== true) {
                throw new RuntimeException('Invalid CDR Word document.');
            }
            try {
                if ($zip->locateName('[Content_Types].xml') === false || $zip->locateName('word/document.xml') === false) {
                    throw new RuntimeException('Invalid CDR Word document.');
                }
            } finally {
                $zip->close();
            }
        } finally {
            unlink($path);
        }
    }

    private function keyFor(int $cdrId, int $generation): string
    {
        $prefix = "ib39-cdr-$cdrId-$generation";

        return $prefix.'-'.substr(hash_hmac('sha256', $prefix, (string) config('app.key')), 0, 32);
    }
}
