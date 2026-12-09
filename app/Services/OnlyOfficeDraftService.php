<?php

namespace App\Services;

use App\Models\Ib39CdrPhotoVersion;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OnlyOfficeDraftService
{
    private const MAX_DOCX_BYTES = 20 * 1024 * 1024;

    public const SCOPES = [
        'pswdo-initial-interview',
        'pswdo-profiling-interview',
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

        $result = $this->onlyOffice->convertHtmlUrlAsync($sourceUrl, $convertKey, $title);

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
            Storage::disk('local')->delete($pendingPath);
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
    public function saveEditedBinary(string $scope, int $entityId, string $binary): array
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
        $metaPath = $this->metaPath($scope, $entityId);
        if (! Storage::disk('local')->exists($metaPath)) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get($metaPath), true);

        return is_array($decoded) ? $decoded : [];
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

    /**
     * Build the full-page ONLYOFFICE editor Response using a native PHPWord
     * .docx generator (instant, zero HTML conversion lag, native Word headers/footers).
     *
     * @param  callable(): string  $docxBinaryProvider
     * @param  array<string, mixed>  $extraMeta
     */
    public function tryRenderNativeDocxEditorResponse(
        string $scope,
        int $entityId,
        string $documentTitle,
        string $filename,
        string $sourceHash,
        callable $docxBinaryProvider,
        User $user,
        bool $canEdit,
        string $backUrl,
        string $backLabel,
        ?string $downloadPdfUrl,
        string $previewUrl,
        array $extraMeta = [],
    ): ?Response {
        if (! $this->onlyOffice->isEnabled()) {
            return null;
        }

        try {
            if ($this->hasReadyDocx($scope, $entityId, $sourceHash)) {
                $meta = $this->readMeta($scope, $entityId);
            } else {
                $saved = $this->storeConvertedBinary($scope, $entityId, $sourceHash, $docxBinaryProvider(), $extraMeta);
                $meta = $saved['meta'];
            }
        } catch (Throwable $exception) {
            Log::warning('ONLYOFFICE native .docx preparation failed; falling back to HTML preview.', [
                'scope' => $scope,
                'entity_id' => $entityId,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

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

        return response()->view('onlyoffice.editor', [
            'pageTitle' => $documentTitle,
            'documentServerUrl' => $this->onlyOffice->documentServerUrl(),
            'editorConfig' => $editorConfig,
            'preparing' => false,
            'pollConvertUrl' => '',
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
            'downloadUrl' => $downloadPdfUrl,
            'downloadDocxUrl' => route('onlyoffice.drafts.download-docx', [
                'scope' => $scope,
                'entityId' => $entityId,
            ]),
            'regenerateDocxUrl' => route('onlyoffice.drafts.regenerate-docx', [
                'scope' => $scope,
                'entityId' => $entityId,
                'return' => $previewUrl,
            ]),
            'canEdit' => $canEdit,
            'hasNewerFormRevision' => (bool) ($meta['custom_edited'] ?? false)
                && (string) ($meta['source_hash'] ?? '') !== $sourceHash,
        ])->withHeaders([
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Build the full-page ONLYOFFICE editor Response for any draft scope, or
     * return null if ONLYOFFICE is disabled or temporarily unreachable so the
     * caller can fall back to its built-in HTML preview.
     *
     * @param  callable(): string  $htmlProvider
     */
    public function tryRenderEditorResponse(
        string $scope,
        int $entityId,
        string $documentTitle,
        string $filename,
        string $sourceHash,
        callable $htmlProvider,
        User $user,
        bool $canEdit,
        string $backUrl,
        string $backLabel,
        ?string $downloadPdfUrl,
        string $previewUrl,
    ): ?Response {
        if (! $this->onlyOffice->isEnabled()) {
            return null;
        }

        $preparing = false;
        $meta = [];

        if ($this->hasReadyDocx($scope, $entityId, $sourceHash)) {
            $meta = $this->readMeta($scope, $entityId);
        } else {
            try {
                $started = $this->startAsyncConversion($scope, $entityId, $sourceHash, $htmlProvider);
                if ($started['ready']) {
                    $meta = $started['meta'] ?? $this->readMeta($scope, $entityId);
                } else {
                    $preparing = true;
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
            'regenerateDocxUrl' => route('onlyoffice.drafts.regenerate-docx', [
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
