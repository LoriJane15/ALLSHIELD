<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ib39CdrForm;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39CdrStatusHistory;
use App\Models\User;
use App\Support\Ib39CdrFormSchema;
use Illuminate\Support\Facades\DB;

class Ib39CdrDraftService
{
    public function __construct(
        private readonly Ib39CdrStatusService $statuses,
        private readonly Ib39CdrDocumentHistory $documents,
    ) {}

    public function save(
        Ib39CdrProcessing $processing,
        array $content,
        User $actor,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?int $generation = null,
        ?int $revisionId = null,
    ): Ib39CdrForm {
        $save = function (?callable $track = null) use ($processing, $content, $actor, $ipAddress, $userAgent, $generation, $revisionId): Ib39CdrForm {
            $locked = Ib39CdrProcessing::query()->lockForUpdate()->findOrFail($processing->id);
            abort_unless($locked->surfacedFormerRebel()->whereDoesntHave('cancellation')->exists(), 403);
            $currentRevision = $track !== null ? $this->documents->latestDraft($locked) : null;
            if ($track !== null) {
                abort_if($generation !== (int) $locked->draft_editor_generation
                    || $revisionId !== ($currentRevision?->id ?? 0),
                    409, 'A newer Custodial Debriefing Report revision exists. Reload the workspace before saving.');
            }
            $form = Ib39CdrForm::query()
                ->where('cdr_processing_id', $locked->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousContent = $form->content;

            $summary = Ib39CdrFormSchema::changeSummary($previousContent ?? [], $content);
            $this->statuses->recordDraftSaved($locked, $actor, $ipAddress, $userAgent);
            $locked->refresh();
            if ($summary === []) {
                return $form->setRelation('processing', $locked)->setRelation('currentDocumentRevision', $currentRevision);
            }

            $form->update([
                'schema_version' => Ib39CdrFormSchema::VERSION,
                'content' => $content,
                'last_edited_by' => $actor->id,
            ]);
            $form->refresh();
            if ($track !== null) {
                $currentRevision = $this->documents->saveWorkspace($locked, $form->content, $actor, $track);
            }
            $locked->statusHistories()->create([
                'user_id' => $actor->id,
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'event' => $previousContent === null ? 'draft_saved' : 'draft_updated',
                'remarks' => Ib39CdrStatusHistory::draftRemarks($summary, 'workspace', $currentRevision?->version_number),
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
            ]);
            AuditLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'ib39_cdr_draft_saved',
                'entity_type' => Ib39CdrProcessing::class,
                'entity_id' => $locked->id,
                'previous_values' => null,
                'new_values' => ['schema_version' => Ib39CdrFormSchema::VERSION],
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 1000) : null,
            ]);

            return $form->setRelation('processing', $locked)->setRelation('currentDocumentRevision', $currentRevision);
        };

        return $this->documents->enabled() ? $this->documents->transaction($save) : DB::transaction(fn () => $save(), 5);
    }
}
