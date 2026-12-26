<?php

namespace App\Services;

use App\Enums\JapicCertificationStatus;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\AuditLog;
use App\Models\Ib39CdrDocumentRevision;
use App\Models\Ib39CdrPhotoVersion;
use App\Models\Ib39CdrProcessing;
use App\Models\JapicCertificationDocumentVersion;
use App\Models\JapicCertificationProcessing;
use App\Models\PswdoEnrollment;
use App\Models\PswdoEnrollmentDocumentDraft;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class OnlyOfficeDraftService
{
    private const MAX_DOCX_BYTES = 20 * 1024 * 1024;

    public const INITIAL_INTERVIEW_SCOPE = 'pswdo-initial-interview';
    public const PROFILING_INTERVIEW_SCOPE = 'pswdo-profiling-interview';

    public const SCOPES = [
        self::INITIAL_INTERVIEW_SCOPE,
        self::PROFILING_INTERVIEW_SCOPE,
        'pswdo-endorsement-letter',
        'ib39-cdr',
        'ib39-fea',
        'japic-certification',
    ];

    public function __construct(private readonly OnlyOfficeService $onlyOffice) {}

    public function isValidScope(string $scope): bool
    {
        return in_array($scope, self::SCOPES, true);
    }

    public function isInterviewScope(string $scope): bool
    {
        return in_array($scope, [self::INITIAL_INTERVIEW_SCOPE, self::PROFILING_INTERVIEW_SCOPE], true);
    }

    public function storagePath(string $scope, int $entityId): string
    {
        return sprintf('onlyoffice/drafts/%s/%d/draft.docx', $scope, $entityId);
    }

    public function metaPath(string $scope, int $entityId): string
    {
        return sprintf('onlyoffice/drafts/%s/%d/draft.meta.json', $scope, $entityId);
    }

    public function convertTempPath(string $tokenId): string
    {
        return sprintf('onlyoffice/convert-temp/%s.html', $tokenId);
    }

    public function pendingPath(string $scope, int $entityId): string
    {
        return sprintf('onlyoffice/drafts/%s/%d/draft.pending.json', $scope, $entityId);
    }

    /**
     * Check whether a ready .docx already exists and matches $sourceHash (or has custom edits).
     */
    public function hasReadyDocx(string $scope, int $entityId, string $sourceHash): bool
    {
        if ($this->isInterviewScope($scope)) {
            $meta = $this->readMeta($scope, $entityId);

            return $this->interviewVersionAvailable($scope, $meta, $sourceHash);
        }

        $path = $this->storagePath($scope, $entityId);
        if (! Storage::disk('local')->exists($path)) {
            return false;
        }

        $meta = $this->readMeta($scope, $entityId);
        $customEdited = (bool) ($meta['custom_edited'] ?? false);
        $storedHash = (string) ($meta['source_hash'] ?? '');

        return $customEdited || $storedHash === $sourceHash;
    }

    /**
     * Initiate a non-blocking HTML -> DOCX conversion via ONLYOFFICE ConvertService.
     *
     * @param  callable(): string  $htmlProvider
     * @return array{ready: bool, meta?: array<string, mixed>, percent?: int}
     */
    public function startAsyncConversion(string $scope, int $entityId, string $sourceHash, callable $htmlProvider): array
    {
        $html = $htmlProvider();
        $tokenId = Str::uuid()->toString();
        $tempPath = $this->convertTempPath($tokenId);

        if (! Storage::disk('local')->put($tempPath, $html)) {
            throw new RuntimeException('Unable to write temporary HTML for ONLYOFFICE conversion.');
        }

        $token = $this->onlyOffice->createConvertSourceToken($tokenId, 300);
        $sourceUrl = $this->onlyOffice->toInternalUrl(route('onlyoffice.convert-source', [
            'tokenId' => $tokenId,
            'token' => $token,
        ]));
        $convertKey = sprintf('conv-%s-%d-%s', $scope, $entityId, substr(hash('sha256', $tokenId), 0, 12));
        $title = $scope.'-'.$entityId.'.html';

        try {
            $result = $this->onlyOffice->convertHtmlUrlAsync($sourceUrl, $convertKey, $title);
        } catch (Throwable $exception) {
            if ($this->isInterviewScope($scope)) {
                Storage::disk('local')->delete($tempPath);
            }

            throw $exception;
        }

        if ($result['endConvert'] && is_string($result['fileUrl']) && $result['fileUrl'] !== '') {
            try {
                $binary = $this->onlyOffice->fetchEditedDocument($result['fileUrl']);
                $saved = $this->storeConvertedBinary($scope, $entityId, $sourceHash, $binary);

                return ['ready' => true, 'meta' => $saved['meta']];
            } finally {
                Storage::disk('local')->delete($tempPath);
            }
        }

        Storage::disk('local')->put(
            $this->pendingPath($scope, $entityId),
            json_encode([
                'token_id' => $tokenId,
                'source_url' => $sourceUrl,
                'convert_key' => $convertKey,
                'title' => $title,
                'source_hash' => $sourceHash,
                'created_at' => now()->toIso8601String(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}'
        );

        return [
            'ready' => false,
            'percent' => $result['percent'],
        ];
    }

    /**
     * Poll an in-progress ONLYOFFICE HTML -> DOCX conversion and persist the
     * resulting .docx once complete.
     *
     * @return array{ready: bool, percent?: int}
     */
    public function pollAsyncConversion(string $scope, int $entityId): array
    {
        $pendingPath = $this->pendingPath($scope, $entityId);
        if (! Storage::disk('local')->exists($pendingPath)) {
            if ($this->isInterviewScope($scope)) {
                return ['ready' => $this->hasReadyDocx($scope, $entityId, $this->interviewSourceHash($scope, $this->interviewDraft($scope, $entityId)))];
            }

            return ['ready' => Storage::disk('local')->exists($this->storagePath($scope, $entityId))];
        }

        $pending = json_decode((string) Storage::disk('local')->get($pendingPath), true);
        if (! is_array($pending) || ! is_string($pending['source_url'] ?? null) || ! is_string($pending['convert_key'] ?? null)) {
            Storage::disk('local')->delete($pendingPath);

            throw new RuntimeException('Invalid pending ONLYOFFICE conversion state.');
        }

        $result = $this->onlyOffice->convertHtmlUrlAsync(
            $pending['source_url'],
            $pending['convert_key'],
            (string) ($pending['title'] ?? 'draft.html'),
        );

        if (! $result['endConvert'] || ! is_string($result['fileUrl']) || $result['fileUrl'] === '') {
            return [
                'ready' => false,
                'percent' => $result['percent'],
            ];
        }

        try {
            $binary = $this->onlyOffice->fetchEditedDocument($result['fileUrl']);
            $this->storeConvertedBinary($scope, $entityId, (string) ($pending['source_hash'] ?? ''), $binary);
        } finally {
            $currentPending = $this->isInterviewScope($scope)
                ? json_decode((string) Storage::disk('local')->get($pendingPath), true)
                : $pending;
            if ($currentPending === $pending) {
                Storage::disk('local')->delete($pendingPath);
            }
            if (is_string($pending['token_id'] ?? null) && $pending['token_id'] !== '') {
                Storage::disk('local')->delete($this->convertTempPath($pending['token_id']));
            }
        }

        return ['ready' => true, 'percent' => 100];
    }

    /**
     * @param  array<string, mixed>  $extraMeta
     * @return array{path: string, meta: array<string, mixed>}
     */
    private function storeConvertedBinary(string $scope, int $entityId, string $sourceHash, string $binary, array $extraMeta = []): array
    {
        if ($binary === '' || strlen($binary) > self::MAX_DOCX_BYTES || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('Converted .docx from ONLYOFFICE is invalid.');
        }

        if ($this->isInterviewScope($scope)) {
            return $this->interviewTransaction($scope, function (string $diskName, ?string &$writtenPath) use ($scope, $entityId, $sourceHash, $binary): array {
                $draft = $this->interviewDraft($scope, $entityId, lock: true);
                abort_unless($this->interviewSourceHash($scope, $draft) === $sourceHash, 409);
                $meta = $draft->payload['_onlyoffice'] ?? [];
                if ($this->interviewVersionAvailable($scope, $meta, $sourceHash)) {
                    return ['path' => $meta['path'], 'meta' => $meta];
                }
                $isSharedVersion = isset($meta['path']) && ($meta['disk'] ?? 's3') !== 'local';
                if (($meta['source_hash'] ?? null) === $sourceHash
                    && (($meta['custom_edited'] ?? false) || ($diskName === 'local' && $isSharedVersion))) {
                    throw new RuntimeException('The saved interview Word revision is unavailable.');
                }

                return $this->storeInterviewVersion($scope, $draft, $this->formatInterviewWord($scope, $binary), $diskName, $writtenPath);
            });
        }

        $path = $this->storagePath($scope, $entityId);
        $previousMeta = $this->readMeta($scope, $entityId);
        $nextVersion = ((int) ($previousMeta['docx_version'] ?? 0)) + 1;

        if (! Storage::disk('local')->put($path, $binary)) {
            throw new RuntimeException('Unable to save converted .docx draft.');
        }

        $meta = array_merge($extraMeta, [
            'source_hash' => $sourceHash,
            'custom_edited' => false,
            'docx_version' => $nextVersion,
            'sha256' => hash('sha256', $binary),
            'updated_at' => now()->toIso8601String(),
        ]);
        $this->writeMeta($scope, $entityId, $meta);

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /**
     * Ensure a .docx exists for this scope/entity and matches $sourceHash unless
     * the user already saved custom edits inside ONLYOFFICE.
     *
     * @param  callable(): string  $htmlProvider
     * @return array{path: string, meta: array<string, mixed>}
     */
    public function ensureDocx(string $scope, int $entityId, string $sourceHash, callable $htmlProvider): array
    {
        $path = $this->storagePath($scope, $entityId);
        $meta = $this->readMeta($scope, $entityId);

        $exists = Storage::disk('local')->exists($path);
        $customEdited = (bool) ($meta['custom_edited'] ?? false);
        $storedHash = (string) ($meta['source_hash'] ?? '');

        if (! $exists || (! $customEdited && $storedHash !== $sourceHash)) {
            return $this->regenerate($scope, $entityId, $sourceHash, $htmlProvider);
        }

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /**
     * Convert fresh HTML from $htmlProvider into .docx via ONLYOFFICE ConvertService
     * and store it privately.
     *
     * @param  callable(): string  $htmlProvider
     * @return array{path: string, meta: array<string, mixed>}
     */
    public function regenerate(string $scope, int $entityId, string $sourceHash, callable $htmlProvider): array
    {
        $html = $htmlProvider();
        $tokenId = Str::uuid()->toString();
        $tempPath = $this->convertTempPath($tokenId);

        if (! Storage::disk('local')->put($tempPath, $html)) {
            throw new RuntimeException('Unable to write temporary HTML for ONLYOFFICE conversion.');
        }

        try {
            $token = $this->onlyOffice->createConvertSourceToken($tokenId);
            $sourceUrl = $this->onlyOffice->toInternalUrl(route('onlyoffice.convert-source', [
                'tokenId' => $tokenId,
                'token' => $token,
            ]));
            $convertKey = sprintf('conv-%s-%d-%s', $scope, $entityId, substr(hash('sha256', $tokenId), 0, 12));
            $binary = $this->onlyOffice->convertHtmlUrlToDocx($sourceUrl, $convertKey, $scope.'-'.$entityId.'.html');
        } finally {
            Storage::disk('local')->delete($tempPath);
        }

        if ($binary === '' || strlen($binary) > self::MAX_DOCX_BYTES || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('Converted .docx from ONLYOFFICE is invalid.');
        }

        $path = $this->storagePath($scope, $entityId);
        $previousMeta = $this->readMeta($scope, $entityId);
        $nextVersion = ((int) ($previousMeta['docx_version'] ?? 0)) + 1;

        if (! Storage::disk('local')->put($path, $binary)) {
            throw new RuntimeException('Unable to save converted .docx draft.');
        }

        $meta = [
            'source_hash' => $sourceHash,
            'custom_edited' => false,
            'docx_version' => $nextVersion,
            'sha256' => hash('sha256', $binary),
            'updated_at' => now()->toIso8601String(),
        ];
        $this->writeMeta($scope, $entityId, $meta);

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /**
     * Save an edited .docx returned by ONLYOFFICE callback.
     *
     * @return array{path: string, meta: array<string, mixed>}
     */
    public function saveEditedBinary(string $scope, int $entityId, string $binary, ?string $activeCdrKey = null): array
    {
        $size = strlen($binary);
        if ($size === 0 || $size > self::MAX_DOCX_BYTES || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('The edited document returned by ONLYOFFICE is not a valid .docx file.');
        }

        $path = $this->storagePath($scope, $entityId);
        $previousMeta = $this->readMeta($scope, $entityId);
        $nextVersion = ((int) ($previousMeta['docx_version'] ?? 0)) + 1;

        if (! Storage::disk('local')->put($path, $binary)) {
            throw new RuntimeException('Unable to save edited .docx draft.');
        }

        $meta = array_filter([
            'source_hash' => (string) ($previousMeta['source_hash'] ?? ''),
            'photo_version_id' => $previousMeta['photo_version_id'] ?? null,
            'custom_edited' => true,
            'docx_version' => $nextVersion,
            'sha256' => hash('sha256', $binary),
            'updated_at' => now()->toIso8601String(),
            'active_cdr_key' => $activeCdrKey,
        ], static fn ($value): bool => $value !== null);
        $this->writeMeta($scope, $entityId, $meta);

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /** @param array<string, mixed> $meta */
    public function documentKey(string $scope, int $entityId, array $meta): string
    {
        $version = (int) ($meta['docx_version'] ?? 1);
        $shortHash = substr((string) ($meta['sha256'] ?? ''), 0, 12);

        return sprintf('%s-%d-v%d-%s', $scope, $entityId, $version, $shortHash !== '' ? $shortHash : 'init');
    }

    /** @return array<string, mixed> */
    public function readMeta(string $scope, int $entityId): array
    {
        if ($this->isInterviewScope($scope)) {
            return $this->interviewDraft($scope, $entityId)->payload['_onlyoffice'] ?? [];
        }

        $metaPath = $this->metaPath($scope, $entityId);
        if (! Storage::disk('local')->exists($metaPath)) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get($metaPath), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function interviewSourceHash(string $scope, PswdoEnrollmentDocumentDraft $draft): string
    {
        return ($scope === self::INITIAL_INTERVIEW_SCOPE ? 'iif-v4-rev-' : 'pif-editable-v2-rev-').$draft->revision;
    }

    private function upgradeProfilingLayout(int $entityId, string $sourceHash): void
    {
        $scope = self::PROFILING_INTERVIEW_SCOPE;
        $previousSourceHash = str_replace('-v2-', '-v1-', $sourceHash);
        $meta = $this->readMeta($scope, $entityId);
        if (! ($meta['custom_edited'] ?? false) || ($meta['source_hash'] ?? null) !== $previousSourceHash) {
            return;
        }

        $this->interviewTransaction($scope, function (string $diskName, ?string &$writtenPath) use ($scope, $entityId, $sourceHash, $previousSourceHash): void {
            $draft = $this->interviewDraft($scope, $entityId, lock: true);
            $meta = $draft->payload['_onlyoffice'] ?? [];
            if ($this->interviewSourceHash($scope, $draft) !== $sourceHash
                || ! ($meta['custom_edited'] ?? false) || ($meta['source_hash'] ?? null) !== $previousSourceHash) {
                return;
            }

            $existingDisk = $meta['disk'] ?? 'local';
            $binary = $this->isInterviewDisk($scope, $existingDisk) && isset($meta['path'])
                ? Storage::disk($existingDisk)->get($meta['path']) : null;
            if (! is_string($binary) || ! hash_equals($meta['sha256'] ?? '', hash('sha256', $binary))) {
                throw new RuntimeException('The edited Profiling Interview Form could not be read for the layout update.');
            }

            $formatted = $this->formatInterviewWord($scope, $binary, refreshProfilingLayout: true);
            $this->storeInterviewVersion($scope, $draft, $formatted, $diskName, $writtenPath, preserveManualEdits: true);
        });
    }

    private function interviewType(string $scope): PswdoEnrollmentDocumentType
    {
        return match ($scope) {
            self::INITIAL_INTERVIEW_SCOPE => PswdoEnrollmentDocumentType::InitialInterviewForm,
            self::PROFILING_INTERVIEW_SCOPE => PswdoEnrollmentDocumentType::ProfilingInterviewForm,
        };
    }

    public function initialInterviewDisk(): ?string
    {
        $disk = config('filesystems.cdr_disk') ?: 's3';

        if ($this->isInitialInterviewDisk($disk)) {
            return $disk;
        }

        return config('app.env') === 'local' ? 'local' : null;
    }

    private function isInitialInterviewDisk(string $disk): bool
    {
        if ($disk === 'local') {
            return config('app.env') === 'local';
        }

        $config = config('filesystems.disks.'.$disk, []);

        return ($config['driver'] ?? null) === 's3' && filled($config['bucket'] ?? null);
    }

    private function interviewVersionAvailable(string $scope, array $meta, string $sourceHash): bool
    {
        $disk = $meta['disk'] ?? 's3';

        return ($meta['source_hash'] ?? null) === $sourceHash
            && isset($meta['path'])
            && $this->isInterviewDisk($scope, $disk)
            && Storage::disk($disk)->exists($meta['path']);
    }

    private function isInterviewDisk(string $scope, string $disk): bool
    {
        return ($scope === self::PROFILING_INTERVIEW_SCOPE && $disk === 'local') || $this->isInitialInterviewDisk($disk);
    }

    public function interviewWord(string $scope, int $entityId, ?string $key = null, ?int $version = null): StreamedResponse
    {
        $draft = $this->interviewDraft($scope, $entityId);
        $meta = $draft->payload['_onlyoffice'] ?? [];
        if ($version !== null) {
            $meta = $meta['versions'][$version] ?? [];
        } else {
            abort_unless(($meta['source_hash'] ?? null) === $this->interviewSourceHash($scope, $draft), $key === null ? 404 : 409);
            abort_if($key !== null && ! hash_equals($this->documentKey($scope, $entityId, $meta), $key), 409);
        }
        $diskName = $meta['disk'] ?? 's3';
        abort_unless(isset($meta['path']), 404);
        abort_unless($this->isInterviewDisk($scope, $diskName), 503);
        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($meta['path']), 404);
        $filename = $scope === self::INITIAL_INTERVIEW_SCOPE ? 'initial-interview-form' : 'profiling-interview-form';

        return $disk->response($meta['path'], $filename.($version === null ? '' : '-v'.$version).'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ], $key === null ? 'attachment' : 'inline');
    }

    public function saveInterviewEdit(string $scope, int $entityId, array $payload): void
    {
        $actorId = filter_var($payload['users'][0] ?? null, FILTER_VALIDATE_INT);
        $key = $payload['key'] ?? null;
        abort_unless($actorId && is_string($key), 403);
        $actor = User::query()->findOrFail($actorId);
        $receipt = hash('sha256', $key."\n".$payload['url']);

        $action = $scope === self::INITIAL_INTERVIEW_SCOPE ? 'pswdo_iif_onlyoffice_saved' : 'pswdo_pif_onlyoffice_saved';
        $this->interviewTransaction($scope, function (string $diskName, ?string &$writtenPath) use ($scope, $entityId, $payload, $actor, $key, $receipt, $action): void {
            $enrollment = PswdoEnrollment::query()->lockForUpdate()->findOrFail($entityId);
            Gate::forUser($actor)->authorize('editDraft', [$enrollment, $this->interviewType($scope)]);
            $draft = $this->interviewDraft($scope, $entityId, lock: true);
            $meta = $draft->payload['_onlyoffice'] ?? [];
            if (AuditLog::query()->where('entity_type', PswdoEnrollmentDocumentDraft::class)->where('entity_id', $draft->id)
                ->where('action', $action)->where('new_values->receipt', $receipt)->exists()) {
                return;
            }
            abort_unless(($meta['source_hash'] ?? null) === $this->interviewSourceHash($scope, $draft)
                && (hash_equals($this->documentKey($scope, $entityId, $meta), $key)
                    || hash_equals($meta['active_key'] ?? '', $key)), 409);

            $binary = $this->onlyOffice->fetchEditedDocument($payload['url'], allowRedirects: false);
            if (hash_equals($meta['sha256'], hash('sha256', $binary))) {
                return;
            }
            $contentHash = $this->interviewContentHash($binary);
            if (hash_equals($meta['content_hash'] ?? '', $contentHash)) {
                return;
            }
            $draft->revision++;
            $saved = $this->storeInterviewVersion($scope, $draft, $binary, $diskName, $writtenPath, $key, (int) $payload['status'] === 6, $contentHash);
            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => $action,
                'entity_type' => PswdoEnrollmentDocumentDraft::class,
                'entity_id' => $draft->id,
                'new_values' => ['revision' => $draft->revision, 'version' => $saved['meta']['docx_version'], 'receipt' => $receipt],
            ]);
        });
    }

    private function interviewDraft(string $scope, int $entityId, bool $lock = false): PswdoEnrollmentDocumentDraft
    {
        return PswdoEnrollmentDocumentDraft::query()->where('pswdo_enrollment_id', $entityId)
            ->where('document_type', $this->interviewType($scope))
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }

    private function interviewTransaction(string $scope, callable $operation): mixed
    {
        $diskName = $this->initialInterviewDisk() ?? ($scope === self::PROFILING_INTERVIEW_SCOPE ? 'local' : null)
            ?? throw new RuntimeException('Interview forms require private document storage.');
        $writtenPath = null;
        try {
            return DB::transaction(function () use ($operation, $diskName, &$writtenPath): mixed {
                return $operation($diskName, $writtenPath);
            });
        } catch (Throwable $exception) {
            if ($writtenPath !== null) {
                try {
                    Storage::disk($diskName)->delete($writtenPath);
                } catch (Throwable) {
                    Log::warning('An uncommitted Initial Interview Form file could not be removed.');
                }
            }

            throw $exception;
        }
    }

    private function storeInterviewVersion(string $scope, PswdoEnrollmentDocumentDraft $draft, string $binary, string $diskName, ?string &$writtenPath, ?string $editorKey = null, bool $keepEditing = false, ?string $contentHash = null, bool $preserveManualEdits = false): array
    {
        if (strlen($binary) > self::MAX_DOCX_BYTES || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('The Initial Interview Form is not a valid .docx file.');
        }

        $payload = $draft->payload;
        $previous = $payload['_onlyoffice'] ?? [];
        $versions = $previous['versions'] ?? [];
        $version = (int) ($previous['docx_version'] ?? 0) + 1;
        $path = 'onlyoffice/drafts/'.$scope.'/'.$draft->pswdo_enrollment_id.'/'.Str::uuid().'.docx';
        $meta = [
            'disk' => $diskName,
            'path' => $path,
            'source_hash' => $this->interviewSourceHash($scope, $draft),
            'docx_version' => $version,
            'sha256' => hash('sha256', $binary),
            'content_hash' => $contentHash ?? $this->interviewContentHash($binary),
            'custom_edited' => $editorKey !== null || $preserveManualEdits,
            'active_key' => $keepEditing ? $editorKey : null,
        ];
        $versions[$version] = $meta;
        $payload['_onlyoffice'] = [...$meta, 'versions' => $versions];
        $disk = Storage::disk($diskName);
        if (! $disk->put($path, $binary)) {
            throw new RuntimeException('Unable to store the Initial Interview Form in private storage.');
        }

        $writtenPath = $path;
        $draft->forceFill(['payload' => $payload])->save();

        return ['path' => $path, 'meta' => $meta];
    }

    private function interviewContentHash(string $binary): string
    {
        if (strlen($binary) > self::MAX_DOCX_BYTES || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('The Initial Interview Form is not a valid .docx file.');
        }
        $path = tempnam(sys_get_temp_dir(), 'iif-hash-');
        if ($path === false) {
            throw new RuntimeException('Unable to read the Initial Interview Form package.');
        }

        $archive = new ZipArchive;
        try {
            if (file_put_contents($path, $binary) !== strlen($binary) || $archive->open($path, ZipArchive::CHECKCONS) !== true) {
                throw new RuntimeException('Unable to open the Initial Interview Form package.');
            }
            try {
                if ($archive->locateName('word/document.xml') === false || $archive->locateName('[Content_Types].xml') === false) {
                    throw new RuntimeException('The Initial Interview Form package is missing required Word content.');
                }
                $parts = [];
                for ($index = 0; $index < $archive->numFiles; $index++) {
                    $member = $archive->statIndex($index);
                    $name = $member['name'] ?? '';
                    if (str_starts_with($name, 'word/') && ! str_ends_with($name, '/')
                        && ! in_array($name, ['word/settings.xml', 'word/webSettings.xml'], true)) {
                        $part = $archive->getStream($name);
                        if ($part === false) {
                            throw new RuntimeException('Unable to read an Initial Interview Form document part.');
                        }
                        try {
                            $hash = hash_init('sha256');
                            hash_update_stream($hash, $part);
                            $parts[$name] = hash_final($hash);
                        } finally {
                            fclose($part);
                        }
                    }
                }
                ksort($parts);

                return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
            } finally {
                $archive->close();
            }
        } finally {
            unlink($path);
        }
    }

    private function formatInterviewWord(string $scope, string $binary, bool $refreshProfilingLayout = false): string
    {
        $path = tempnam(sys_get_temp_dir(), 'iif-docx-');
        if ($path === false) {
            throw new RuntimeException('Unable to prepare the Initial Interview Form archive.');
        }

        $archive = new ZipArchive;
        try {
            if (file_put_contents($path, $binary) !== strlen($binary) || $archive->open($path, ZipArchive::CHECKCONS) !== true) {
                throw new RuntimeException('Unable to open the converted Initial Interview Form archive.');
            }
            try {
                $xml = new DOMDocument;
                $document = $archive->getFromName('word/document.xml');
                if (! is_string($document) || ! $xml->loadXML($document, LIBXML_NONET)) {
                    throw new RuntimeException('The converted Initial Interview Form is missing its document content.');
                }
                $namespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
                $xpath = new DOMXPath($xml);
                $xpath->registerNamespace('w', $namespace);

                // HTML import drops page breaks and defaults to US Letter.
                $pageSize = $xpath->query('/w:document/w:body/w:sectPr/w:pgSz')->item(0);
                if (! $pageSize) {
                    throw new RuntimeException('The Initial Interview Form page size could not be set.');
                }
                $pageSize->setAttributeNS($namespace, 'w:w', '11906');
                $pageSize->setAttributeNS($namespace, 'w:h', '16838');
                $profiling = $scope === self::PROFILING_INTERVIEW_SCOPE;
                if ($profiling && ($margins = $xpath->query('/w:document/w:body/w:sectPr/w:pgMar')->item(0))) {
                    foreach (['top' => '600', 'bottom' => '600', 'left' => '720', 'right' => '720'] as $side => $value) {
                        $margins->setAttributeNS($namespace, 'w:'.$side, $value);
                    }
                }
                foreach ($profiling ? [] : range(2, 5) as $page) {
                    $marker = $xpath->query('/w:document/w:body/w:p[.//w:t="__IIF_PAGE_'.$page.'__"]')->item(0);
                    if (! $marker) {
                        throw new RuntimeException('A page boundary is missing from the converted interview form.');
                    }
                    $paragraph = $xml->createElementNS($namespace, 'w:p');
                    $run = $paragraph->appendChild($xml->createElementNS($namespace, 'w:r'));
                    $break = $run->appendChild($xml->createElementNS($namespace, 'w:br'));
                    $break->setAttributeNS($namespace, 'w:type', 'page');
                    $marker->parentNode->replaceChild($paragraph, $marker);
                }
                if ($profiling) {
                    if ($refreshProfilingLayout) {
                        foreach ($xpath->query('/w:document/w:body/w:p[not(.//w:t or .//w:drawing or w:pPr/w:sectPr) and count(w:r)=1 and w:r/w:br[@w:type="page"]]') as $break) {
                            $break->parentNode->removeChild($break);
                        }
                    }
                    $this->setProfilingInterviewTables($xpath, $namespace, preserveWidths: $refreshProfilingLayout);
                }
                foreach ($xpath->query('/w:document/w:body/w:tbl[.//w:t="9. Total number of years in the movement:"]//w:p') as $paragraph) {
                    $properties = $xpath->query('w:pPr', $paragraph)->item(0)
                        ?? $paragraph->insertBefore($xml->createElementNS($namespace, 'w:pPr'), $paragraph->firstChild);
                    $spacing = $xpath->query('w:spacing', $properties)->item(0)
                        ?? $properties->appendChild($xml->createElementNS($namespace, 'w:spacing'));
                    $spacing->setAttributeNS($namespace, 'w:before', '0');
                    $spacing->setAttributeNS($namespace, 'w:after', '0');
                    $hasContent = trim(str_replace("\u{00A0}", ' ', $paragraph->textContent)) !== '';
                    $spacing->setAttributeNS($namespace, 'w:line', $hasContent ? '205' : '100');
                    $spacing->setAttributeNS($namespace, 'w:lineRule', $hasContent ? 'auto' : 'exact');
                }
                foreach ($xpath->query('//w:tbl[.//w:t="Signature over Printed Name"]/w:tr/w:tc/w:p[.//w:t="Signature over Printed Name" or .//w:t="Date"]') as $label) {
                    $properties = $xpath->query('w:pPr', $label)->item(0);
                    if (! $properties || $xpath->query('w:pBdr', $properties)->length) {
                        continue;
                    }
                    $border = $xml->createElementNS($namespace, 'w:pBdr');
                    $top = $border->appendChild($xml->createElementNS($namespace, 'w:top'));
                    $top->setAttributeNS($namespace, 'w:val', 'single');
                    $top->setAttributeNS($namespace, 'w:sz', '5');
                    $properties->insertBefore($border, $properties->firstChild);
                }
                foreach ($xpath->query('/w:document/w:body/w:tbl[.//w:t="Symptoms" or .//w:t="absent-mindedness"]') as $table) {
                    $this->setInitialInterviewColumns($table, $xpath, [1715, 3069, 848, 848, 848, 848, 850]);
                }
                foreach ($xpath->query('/w:document/w:body/w:tbl[.//w:t="19. Did you have explosives when you were in the movement?"]') as $table) {
                    $this->setInitialInterviewColumns($table, $xpath, [1805, 903, 2347, 3971]);
                }
                if (! $refreshProfilingLayout) {
                    $this->setInitialInterviewCheckboxes($xml, $xpath, $namespace);
                }
                if (! $archive->addFromString('word/document.xml', $xml->saveXML())) {
                    throw new RuntimeException('Unable to save the Initial Interview Form page layout.');
                }
            } finally {
                $archive->close();
            }

            return file_get_contents($path) ?: throw new RuntimeException('Unable to read the formatted Initial Interview Form.');
        } finally {
            unlink($path);
        }
    }

    private function setProfilingInterviewTables(DOMXPath $xpath, string $namespace, bool $preserveWidths): void
    {
        $bodyTables = '/w:document/w:body/w:tbl';
        foreach ($xpath->query($bodyTables.'[.//w:t="HIGHEST EDUC. LEVEL COMPLETED"]') as $table) {
            $columns = match (true) {
                $xpath->query('.//w:t[.="RELATION (See code below)" or .="Rel. (code)"]', $table)->length > 0 => [1140, 970, 1000, 470, 540, 630, 820, 1090, 500, 500, 1510, 1296],
                $xpath->query('.//w:t[.="CIVIL STATUS"]', $table)->length > 0 => [1140, 950, 1000, 500, 580, 1050, 1120, 500, 500, 1740, 1386],
                default => [1200, 1050, 1100, 510, 610, 1700, 2200, 2096],
            };
            if (! $preserveWidths || $xpath->query('w:tblGrid/w:gridCol', $table)->length === count($columns)) {
                $this->setInitialInterviewColumns($table, $xpath, $columns);
            }

            $headerRows = count($columns) === 8 ? 2 : 3;
            foreach ($xpath->query('w:tr', $table) as $index => $row) {
                $flags = $index < $headerRows ? ['cantSplit', 'tblHeader'] : ['cantSplit'];
                foreach ($flags as $flag) {
                    $this->setProfilingRowFlag($xpath, $row, $namespace, $flag);
                }
            }
        }

        foreach ($xpath->query($bodyTables.'[.//w:t[starts-with(.,"7. Please check if you or any of your family members hold")]]') as $table) {
            if (! $preserveWidths || $xpath->query('w:tblGrid/w:gridCol', $table)->length === 6) {
                // HTML import may append empty cells after a cell that already spans the row.
                foreach ($xpath->query('w:tr', $table) as $row) {
                    $column = 0;
                    foreach ($xpath->query('w:tc', $row) as $cell) {
                        $span = max(1, (int) $xpath->evaluate('string(w:tcPr/w:gridSpan/@w:val)', $cell));
                        if ($column >= 6 && trim(str_replace("\u{00A0}", ' ', $cell->textContent)) === ''
                            && ! $xpath->query('.//w:drawing | .//w:sdt', $cell)->length) {
                            $row->removeChild($cell);
                        }
                        $column += $span;
                    }
                }
                $this->setInitialInterviewColumns($table, $xpath, [1770, 900, 2563, 1770, 900, 2563]);
            }
            foreach ($xpath->query('w:tr', $table) as $index => $row) {
                $this->setProfilingRowFlag($xpath, $row, $namespace, 'cantSplit');
                if ($index < 2) {
                    $this->setProfilingRowFlag($xpath, $row, $namespace, 'tblHeader');
                }
            }
        }

        foreach ($xpath->query($bodyTables) as $table) {
            $xml = $table->ownerDocument;
            foreach ($xpath->query('.//w:p', $table) as $paragraph) {
                $properties = $xpath->query('w:pPr', $paragraph)->item(0)
                    ?? $paragraph->insertBefore($xml->createElementNS($namespace, 'w:pPr'), $paragraph->firstChild);
                $spacing = $xpath->query('w:spacing', $properties)->item(0)
                    ?? $properties->appendChild($xml->createElementNS($namespace, 'w:spacing'));
                foreach (['before' => '0', 'after' => '0', 'beforeAutospacing' => '0', 'afterAutospacing' => '0', 'line' => '260', 'lineRule' => 'atLeast'] as $key => $value) {
                    $spacing->setAttributeNS($namespace, 'w:'.$key, $value);
                }

                foreach ([$properties, ...iterator_to_array($xpath->query('.//w:r[w:t]', $paragraph))] as $element) {
                    $runProperties = $xpath->query('w:rPr', $element)->item(0);
                    if (! $runProperties) {
                        $runProperties = $xml->createElementNS($namespace, 'w:rPr');
                        $element->insertBefore($runProperties, $element === $properties ? null : $element->firstChild);
                    }
                    foreach (['sz' => '22', 'szCs' => '22', 'vertAlign' => 'baseline'] as $property => $value) {
                        $setting = $xpath->query('w:'.$property, $runProperties)->item(0)
                            ?? $runProperties->appendChild($xml->createElementNS($namespace, 'w:'.$property));
                        $setting->setAttributeNS($namespace, 'w:val', $value);
                    }
                }
            }
            foreach ($xpath->query('.//w:tcPr/w:vAlign', $table) as $alignment) {
                $alignment->setAttributeNS($namespace, 'w:val', 'top');
            }
        }

        foreach ($xpath->query($bodyTables.'/w:tr[.//w:t="Signature over Complete Name" or .//w:t="How many members?"]') as $row) {
            $this->setProfilingRowFlag($xpath, $row, $namespace, 'cantSplit');
        }
    }

    private function setProfilingRowFlag(DOMXPath $xpath, DOMElement $row, string $namespace, string $flag): void
    {
        $xml = $row->ownerDocument;
        $properties = $xpath->query('w:trPr', $row)->item(0)
            ?? $row->insertBefore($xml->createElementNS($namespace, 'w:trPr'), $row->firstChild);
        $setting = $xpath->query('w:'.$flag, $properties)->item(0)
            ?? $properties->appendChild($xml->createElementNS($namespace, 'w:'.$flag));
        $setting->setAttributeNS($namespace, 'w:val', '1');
    }

    private function setInitialInterviewCheckboxes(DOMDocument $xml, DOMXPath $xpath, string $namespace): void
    {
        $word14 = 'http://schemas.microsoft.com/office/word/2010/wordml';
        $compatibility = 'http://schemas.openxmlformats.org/markup-compatibility/2006';
        $root = $xml->documentElement;
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:w14', $word14);
        $ignorable = explode(' ', $root->getAttributeNS($compatibility, 'Ignorable'));
        $root->setAttributeNS($compatibility, 'mc:Ignorable', trim(implode(' ', array_unique([...$ignorable, 'w14']))));
        foreach ($xpath->query('//w:r[w:t="☐" or w:t="☒"]') as $index => $run) {
            $control = $xml->createElementNS($namespace, 'w:sdt');
            $run->parentNode->insertBefore($control, $run);
            $properties = $control->appendChild($xml->createElementNS($namespace, 'w:sdtPr'));
            $id = $properties->appendChild($xml->createElementNS($namespace, 'w:id'));
            $id->setAttributeNS($namespace, 'w:val', (string) (1000 + $index));
            $checkbox = $properties->appendChild($xml->createElementNS($word14, 'w14:checkbox'));
            $checked = $checkbox->appendChild($xml->createElementNS($word14, 'w14:checked'));
            $checked->setAttributeNS($word14, 'w14:val', $run->textContent === '☒' ? '1' : '0');
            foreach (['checkedState' => '2612', 'uncheckedState' => '2610'] as $state => $code) {
                $symbol = $checkbox->appendChild($xml->createElementNS($word14, 'w14:'.$state));
                $symbol->setAttributeNS($word14, 'w14:val', $code);
                $symbol->setAttributeNS($word14, 'w14:font', 'DejaVu Sans');
            }
            $content = $control->appendChild($xml->createElementNS($namespace, 'w:sdtContent'));
            $content->appendChild($run);
        }
    }

    private function setInitialInterviewColumns(DOMElement $table, DOMXPath $xpath, array $columns): void
    {
        $xml = $table->ownerDocument;
        $ns = $table->namespaceURI;
        $grid = $xml->createElementNS($ns, 'w:tblGrid');
        foreach ($columns as $width) {
            $column = $grid->appendChild($xml->createElementNS($ns, 'w:gridCol'));
            $column->setAttributeNS($ns, 'w:w', (string) $width);
        }
        $existing = $xpath->query('w:tblGrid', $table)->item(0);
        if ($existing) {
            $table->replaceChild($grid, $existing);
        } else {
            $table->insertBefore($grid, $xpath->query('w:tr', $table)->item(0));
        }
        $properties = $xpath->query('w:tblPr', $table)->item(0);
        $size = $xpath->query('w:tblW', $properties)->item(0);
        $size->setAttributeNS($ns, 'w:type', 'dxa');
        $size->setAttributeNS($ns, 'w:w', (string) array_sum($columns));
        $layout = $xpath->query('w:tblLayout', $properties)->item(0)
            ?? $properties->appendChild($xml->createElementNS($ns, 'w:tblLayout'));
        $layout->setAttributeNS($ns, 'w:type', 'fixed');
        foreach ($xpath->query('w:tr', $table) as $row) {
            $column = 0;
            foreach ($xpath->query('w:tc/w:tcPr', $row) as $cell) {
                $span = max(1, (int) $xpath->evaluate('string(w:gridSpan/@w:val)', $cell));
                $width = $xpath->query('w:tcW', $cell)->item(0)
                    ?? $cell->insertBefore($xml->createElementNS($ns, 'w:tcW'), $cell->firstChild);
                $width->setAttributeNS($ns, 'w:type', 'dxa');
                $width->setAttributeNS($ns, 'w:w', (string) array_sum(array_slice($columns, $column, $span)));
                $column += $span;
            }
        }
    }

    /**
     * Ensure an existing IB39 CDR ONLYOFFICE .docx reflects the latest uploaded
     * FR photo. For custom-edited drafts, replaces the embedded image in-place
     * (preserving manual edits) and bumps the document version so ONLYOFFICE
     * reloads the new photo; otherwise invalidates the cached .docx to rebuild.
     */
    public function syncCdrPhoto(int $cdrId, Ib39CdrPhotoVersion $photoVersion, CdrDraftDocxService $cdrDocx): void
    {
        $scope = 'ib39-cdr';
        $path = $this->storagePath($scope, $cdrId);
        if (! Storage::disk('local')->exists($path)) {
            return;
        }

        $meta = $this->readMeta($scope, $cdrId);
        if ((int) ($meta['photo_version_id'] ?? 0) === $photoVersion->id) {
            return;
        }

        if ((bool) ($meta['custom_edited'] ?? false)) {
            $currentBinary = Storage::disk('local')->get($path);
            if (is_string($currentBinary) && $currentBinary !== '') {
                $updatedBinary = $cdrDocx->replacePhotoInDocxBinary($currentBinary, $photoVersion);
                if ($updatedBinary !== null && strlen($updatedBinary) <= self::MAX_DOCX_BYTES) {
                    $nextVersion = ((int) ($meta['docx_version'] ?? 0)) + 1;
                    if (Storage::disk('local')->put($path, $updatedBinary)) {
                        $this->writeMeta($scope, $cdrId, array_merge($meta, [
                            'photo_version_id' => $photoVersion->id,
                            'custom_edited' => true,
                            'docx_version' => $nextVersion,
                            'sha256' => hash('sha256', $updatedBinary),
                            'updated_at' => now()->toIso8601String(),
                        ]));

                        return;
                    }
                }
            }
        }

        Storage::disk('local')->delete([
            $path,
            $this->metaPath($scope, $cdrId),
            $this->pendingPath($scope, $cdrId),
        ]);
    }

    public function prepareSavedCdr(Ib39CdrProcessing $cdr, array $content, ?Ib39CdrPhotoVersion $photo): string
    {
        $scope = 'ib39-cdr';
        $sourceHash = hash('sha256', json_encode(['cdr-native-v3', $content, $photo?->id], JSON_THROW_ON_ERROR));
        $disk = Storage::disk('local');
        $path = $this->storagePath($scope, $cdr->id);
        $current = $disk->get($path);
        $meta = $this->readMeta($scope, $cdr->id);

        if (is_string($current) && ($meta['source_hash'] ?? null) === $sourceHash
            && ($meta['sha256'] ?? null) === hash('sha256', $current)) {
            return $this->documentKey($scope, $cdr->id, $meta);
        }

        $binary = app(CdrDraftDocxService::class)->buildDocxBinary($cdr, $content, $photo);
        $saved = $this->storeConvertedBinary($scope, $cdr->id, $sourceHash, $binary, ['photo_version_id' => $photo?->id]);
        if ($this->readMeta($scope, $cdr->id) !== $saved['meta']) {
            throw new RuntimeException('Unable to save CDR preview metadata.');
        }

        return $this->documentKey($scope, $cdr->id, $saved['meta']);
    }

    public function isCurrentLocalCdrKey(int $cdrId, ?string $key): bool
    {
        $meta = $this->readMeta('ib39-cdr', $cdrId);

        return $key !== null && $meta !== [] && (hash_equals($this->documentKey('ib39-cdr', $cdrId, $meta), $key)
            || hash_equals((string) ($meta['active_cdr_key'] ?? ''), $key));
    }

    public function renderCdrEditor(Ib39CdrProcessing $cdr, ?Ib39CdrDocumentRevision $revision, string $documentKey, User $user): Response
    {
        $scope = 'ib39-cdr';
        $routeParameters = ['scope' => $scope, 'entityId' => $cdr->id];
        $reference = $cdr->surfacedFormerRebel->reference_number;
        $canEdit = Gate::forUser($user)->allows('updateDraft', $cdr);
        $fileToken = $this->onlyOffice->createScopedFileAccessToken($scope, $cdr->id, $documentKey, revisionId: $revision?->id);
        $fileUrl = $this->onlyOffice->toInternalUrl(route('onlyoffice.drafts.file', [
            ...$routeParameters,
            'token' => $fileToken,
        ]));
        $callbackUrl = $this->onlyOffice->toInternalUrl(route('onlyoffice.drafts.callback', $routeParameters));

        return response()->view('onlyoffice.editor', [
            'pageTitle' => 'Custodial Debriefing Report Draft — '.$reference,
            'cdrPreview' => true,
            'documentServerUrl' => $this->onlyOffice->documentServerUrl(),
            'editorConfig' => $this->onlyOffice->buildEditorConfig(
                documentKey: $documentKey,
                title: Str::slug($reference, '_').'_CDR_Draft.docx',
                fileUrl: $fileUrl,
                callbackUrl: $callbackUrl,
                user: $user,
                canEdit: $canEdit,
            ),
            'preparing' => false,
            'backUrl' => route('ib39.cdr.edit', $cdr),
            'backLabel' => 'Back to Custodial Debriefing Report Workspace',
            'downloadUrl' => Gate::forUser($user)->allows('downloadDraft', $cdr) ? route('ib39.cdr.download', $cdr) : null,
            'downloadDocxUrl' => route('onlyoffice.drafts.download-docx', $routeParameters),
            'regenerateDocxUrl' => $revision ? route('onlyoffice.drafts.regenerate-docx', [...$routeParameters, 'revision' => $revision->id]) : null,
            'canEdit' => $canEdit,
            'hasNewerFormRevision' => false,
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function renderJapicEditor(JapicCertificationProcessing $processing, JapicCertificationDocumentVersion $version, string $key, User $user): Response
    {
        $scope = 'japic-certification';
        $params = ['scope' => $scope, 'entityId' => $processing->id];
        $reference = $processing->surfacedFormerRebel->reference_number;
        $canEdit = $processing->status === JapicCertificationStatus::Drafting
            && Gate::forUser($user)->allows('editDraft', $processing);
        $token = $this->onlyOffice->createScopedFileAccessToken($scope, $processing->id, $key, revisionId: $version->id);

        return response()->view('onlyoffice.editor', [
            'pageTitle' => 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification Draft · '.$reference,
            'documentServerUrl' => $this->onlyOffice->documentServerUrl(),
            'editorConfig' => $this->onlyOffice->buildEditorConfig(
                documentKey: $key,
                title: Str::slug($reference, '_').'_JAPIC_Certification_Draft.docx',
                fileUrl: $this->onlyOffice->toInternalUrl(route('onlyoffice.drafts.file', [...$params, 'token' => $token])),
                callbackUrl: $this->onlyOffice->toInternalUrl(route('onlyoffice.drafts.callback', $params)),
                user: $user,
                canEdit: $canEdit,
            ),
            'preparing' => false,
            'backUrl' => route('japic.certifications.workspace', $processing),
            'backLabel' => 'Back to Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Workspace',
            'downloadUrl' => null,
            'downloadDocxUrl' => route('onlyoffice.drafts.download-docx', $params),
            'regenerateDocxUrl' => null,
            'canEdit' => $canEdit,
            'hasNewerFormRevision' => false,
            'japicPreview' => true,
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Build the full-page ONLYOFFICE editor Response for any draft scope, or
     * return null if ONLYOFFICE is disabled or temporarily unreachable so the
     * caller can fall back to its built-in HTML preview.
     *
     * @param  (callable(): string)|null  $htmlProvider
     * @param  (callable(): string)|null  $docxProvider
     */
    public function tryRenderEditorResponse(
        string $scope,
        int $entityId,
        string $documentTitle,
        string $filename,
        string $sourceHash,
        ?callable $htmlProvider,
        User $user,
        bool $canEdit,
        string $backUrl,
        string $backLabel,
        ?string $downloadPdfUrl,
        string $previewUrl,
        ?callable $docxProvider = null,
    ): ?Response {
        if (! $this->onlyOffice->isEnabled()) {
            return null;
        }

        $preparing = false;
        $meta = [];

        if ($scope === self::PROFILING_INTERVIEW_SCOPE) {
            try {
                $this->upgradeProfilingLayout($entityId, $sourceHash);
            } catch (Throwable) {
                Log::warning('The edited Profiling Interview Form layout could not be updated.', ['entity_id' => $entityId]);

                return null;
            }
        }

        if ($this->hasReadyDocx($scope, $entityId, $sourceHash)) {
            $meta = $this->readMeta($scope, $entityId);
        } else {
            try {
                if ($docxProvider !== null) {
                    $meta = $this->storeConvertedBinary($scope, $entityId, $sourceHash, $docxProvider())['meta'];
                } else {
                    $started = $this->startAsyncConversion($scope, $entityId, $sourceHash, $htmlProvider);
                    $preparing = ! $started['ready'];
                    if ($started['ready']) {
                        $meta = $started['meta'] ?? $this->readMeta($scope, $entityId);
                    }
                }
            } catch (Throwable $exception) {
                Log::warning('ONLYOFFICE draft preparation failed; falling back to HTML preview.', [
                    'scope' => $scope,
                    'entity_id' => $entityId,
                    'message' => $exception->getMessage(),
                ]);

                return null;
            }
        }

        $editorConfig = null;
        if (! $preparing) {
            $documentKey = $this->documentKey($scope, $entityId, $meta);
            $fileToken = $this->onlyOffice->createScopedFileAccessToken($scope, $entityId, $documentKey);

            $fileUrl = $this->onlyOffice->toInternalUrl(route('onlyoffice.drafts.file', [
                'scope' => $scope,
                'entityId' => $entityId,
                'token' => $fileToken,
            ]));
            $callbackUrl = $this->onlyOffice->toInternalUrl(route('onlyoffice.drafts.callback', [
                'scope' => $scope,
                'entityId' => $entityId,
            ]));

            $editorConfig = $this->onlyOffice->buildEditorConfig(
                documentKey: $documentKey,
                title: $filename,
                fileUrl: $fileUrl,
                callbackUrl: $callbackUrl,
                user: $user,
                canEdit: $canEdit,
            );
        }

        return response()->view('onlyoffice.editor', [
            'pageTitle' => $documentTitle,
            'documentServerUrl' => $this->onlyOffice->documentServerUrl(),
            'editorConfig' => $editorConfig,
            'preparing' => $preparing,
            'pollConvertUrl' => route('onlyoffice.drafts.poll-convert', [
                'scope' => $scope,
                'entityId' => $entityId,
            ]),
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
            'downloadUrl' => $downloadPdfUrl,
            'downloadDocxUrl' => route('onlyoffice.drafts.download-docx', [
                'scope' => $scope,
                'entityId' => $entityId,
            ]),
            'regenerateDocxUrl' => $this->isInterviewScope($scope) ? null : route('onlyoffice.drafts.regenerate-docx', [
                'scope' => $scope,
                'entityId' => $entityId,
                'return' => $previewUrl,
            ]),
            'canEdit' => $canEdit,
            'hasNewerFormRevision' => ! $preparing
                && (bool) ($meta['custom_edited'] ?? false)
                && (string) ($meta['source_hash'] ?? '') !== $sourceHash,
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @param array<string, mixed> $meta */
    private function writeMeta(string $scope, int $entityId, array $meta): void
    {
        Storage::disk('local')->put(
            $this->metaPath($scope, $entityId),
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}'
        );
    }
}
