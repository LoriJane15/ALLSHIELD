<?php

namespace App\Services;

use App\Enums\Ib39CdrPhotoType;
use App\Models\AuditLog;
use App\Models\Ib39CdrPhoto;
use App\Models\Ib39CdrPhotoVersion;
use App\Models\Ib39CdrProcessing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class Ib39CdrPhotoService
{
    public function __construct(
        private readonly Ib39CdrStatusService $statuses,
        private readonly OnlyOfficeDraftService $onlyOfficeDrafts,
        private readonly CdrDraftDocxService $cdrDocx,
        private readonly Ib39CdrDocumentHistory $revisions,
    ) {}

    public function store(
        Ib39CdrProcessing $processing,
        Ib39CdrPhotoType $type,
        UploadedFile $file,
        User $actor,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?int $generation = null,
        ?int $revisionId = null,
    ): Ib39CdrPhotoVersion {
        $mimeType = $file->getMimeType();
        $extension = $mimeType === 'image/png' ? 'png' : 'jpg';
        $path = sprintf('ib39/cdr/%d/photos/%s/%s.%s', $processing->id, $type->value, Str::uuid(), $extension);

        $disk = $this->revisions->uploadDisk();
        if (! Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path))) {
            throw new RuntimeException('The Custodial Debriefing Report photograph could not be stored.');
        }

        try {
            $save = function (?callable $track = null) use ($processing, $type, $file, $actor, $path, $disk, $mimeType, $ipAddress, $userAgent, $generation, $revisionId): Ib39CdrPhotoVersion {
                $locked = Ib39CdrProcessing::query()->lockForUpdate()->findOrFail($processing->id);
                abort_unless($locked->surfacedFormerRebel()->whereDoesntHave('cancellation')->exists(), 403);
                if ($track !== null && $generation !== null) {
                    abort_if($generation !== (int) $locked->draft_editor_generation
                        || $revisionId !== ($this->revisions->latestDraft($locked)?->id ?? 0),
                        409, 'A newer Custodial Debriefing Report revision exists. Reload the workspace before saving.');
                }
                $this->statuses->recordDraftSaved($locked, $actor, $ipAddress, $userAgent);

                $photo = $locked->photos()->firstOrCreate([
                    'photo_type' => $type,
                ]);
                $photo = Ib39CdrPhoto::query()->lockForUpdate()->findOrFail($photo->id);
                $versionNumber = ((int) $photo->versions()->max('version_number')) + 1;

                $version = $photo->versions()->create([
                    'version_number' => $versionNumber,
                    ...($track !== null ? ['storage_disk' => $disk] : []),
                    'storage_path' => $path,
                    'original_filename' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                    'mime_type' => $mimeType,
                    'size_bytes' => $file->getSize(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $actor->id,
                ]);
                $photo->update(['current_photo_version_id' => $version->id]);
                $locked->refresh();
                if ($track !== null) {
                    $revision = $this->revisions->saveWorkspacePhoto($locked, $version, $actor, $track);
                    $version->setRelation('processing', $locked)->setRelation('currentDocumentRevision', $revision);
                }
                $locked->statusHistories()->create([
                    'user_id' => $actor->id,
                    'from_status' => $locked->status,
                    'to_status' => $locked->status,
                    'event' => 'fr_photo_updated',
                    'remarks' => $version->original_filename,
                    'delay_reason' => null,
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                ]);
                AuditLog::query()->create([
                    'user_id' => $actor->id,
                    'action' => 'ib39_cdr_draft_photo_saved',
                    'entity_type' => Ib39CdrProcessing::class,
                    'entity_id' => $locked->id,
                    'previous_values' => null,
                    'new_values' => ['photo_type' => $type->value, 'version_number' => $versionNumber],
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
                ]);

                return $version;
            };

            if ($this->revisions->enabled()) {
                return $this->revisions->transaction($save);
            }

            $version = DB::transaction(fn () => $save(), 5);
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($path);

            throw $exception;
        }

        $this->onlyOfficeDrafts->syncCdrPhoto($processing->id, $version, $this->cdrDocx);

        return $version;
    }

    public function preview(Ib39CdrPhotoVersion $version): StreamedResponse
    {
        abort_unless(str_starts_with($version->storage_path, 'ib39/cdr/'), 404);
        abort_unless(in_array($version->mime_type, ['image/jpeg', 'image/png'], true), 404);
        $disk = Storage::disk($version->storage_disk ?? 'local');
        abort_unless($disk->exists($version->storage_path), 404);

        return $disk->response($version->storage_path, null, [
            'Content-Type' => $version->mime_type,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
