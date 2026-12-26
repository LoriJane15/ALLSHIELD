<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39FeaProcessing;
use App\Models\JapicCertificationProcessing;
use App\Models\PswdoEnrollment;
use App\Models\PswdoEnrollmentDocumentDraft;
use Illuminate\Support\Collection;

class ProcessingWorkspaceHistory
{
    public static function cdr(Ib39CdrProcessing $processing): Collection
    {
        return self::ordered($processing->statusHistories->where('event', '!=', 'draft_processing_started')->map(function ($history) use ($processing): array {
            $draft = $history->draftDetails();

            return [
                'title' => match ($history->event) {
                    'surfaced_fr_created' => 'Draft Created',
                    'processing_started', 'draft_processing_started' => 'Drafting Started',
                    'draft_saved' => 'Saved as Draft',
                    'draft_updated' => 'Draft Updated',
                    'fr_photo_updated' => 'Former Rebel Photo Updated',
                    'direct_final_uploaded', 'final_document_uploaded' => 'Final Custodial Debriefing Report Uploaded',
                    'final_document_replaced' => 'New Final Custodial Debriefing Report Uploaded',
                    'system_authored_finalized' => 'Completed',
                    default => str($history->event)->replace('_', ' ')->title()->toString(),
                },
                'actor' => $history->user?->name ?? 'System',
                'role' => $history->user?->role,
                'at' => $history->created_at,
                'context' => $draft !== [] ? implode(' · ', $draft['summary']) : (filled($history->remarks)
                    ? $history->remarks
                    : (in_array($history->event, ['direct_final_uploaded', 'final_document_uploaded', 'final_document_replaced'], true)
                        ? $processing->finalDocument?->original_filename
                        : null)),
                'id' => $history->id,
                'source' => $draft['source'] ?? null,
                'version' => $draft['version'] ?? null,
            ];
        }));
    }

    public static function japic(JapicCertificationProcessing $processing, bool $canDownloadHistory): Collection
    {
        return self::ordered($processing->histories->map(fn ($history): array => [
            'title' => match ($history->event->value) {
                'started' => 'Draft Created through Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Workspace',
                'draft_saved' => 'Draft Updated through Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Workspace',
                'document_updated_in_onlyoffice' => 'Document updated through OnlyOffice',
                'marked_for_signing' => 'Submitted for Signing',
                'final_uploaded' => 'Final File Uploaded',
                default => str($history->event->value)->replace('_', ' ')->title()->toString(),
            },
            'actor' => $history->actor?->name ?? 'System',
            'role' => $history->actor?->role,
            'at' => $history->occurred_at,
            'context' => match ($history->event->value) {
                'document_updated_in_onlyoffice' => $history->documentVersion ? 'Word version '.$history->documentVersion->version_number : null,
                'final_uploaded' => collect([
                    $history->documentVersion?->original_filename,
                    $history->documentVersion ? 'Version '.$history->documentVersion->version_number : null,
                ])->filter()->join(' · ') ?: null,
                'started', 'draft_saved' => collect([
                    isset($history->metadata['revision']) ? 'Revision '.$history->metadata['revision'] : null,
                    filled($history->metadata['changed_fields'] ?? null)
                        ? 'Updated: '.collect($history->metadata['changed_fields'])->unique()->take(4)->implode(', ')
                        : null,
                ])->filter()->join(' · ') ?: null,
                default => isset($history->metadata['revision'])
                    ? 'Revision '.$history->metadata['revision']
                    : (isset($history->metadata['draft_revision']) ? 'Revision '.$history->metadata['draft_revision'] : null),
            },
            'download_url' => $canDownloadHistory && $history->event->value === 'document_updated_in_onlyoffice' && $history->documentVersion
                ? route('onlyoffice.drafts.download-docx', ['scope' => 'japic-certification', 'entityId' => $processing->id, 'version' => $history->document_version_id])
                : null,
            'id' => $history->id,
        ]))->reverse()->values();
    }

    public static function fea(Ib39FeaProcessing $processing): Collection
    {
        $events = $processing->histories->map(fn ($history): array => [
            'title' => str($history->event)->replace('_', ' ')->title()->toString(),
            'actor' => $history->actor?->name ?? 'System',
            'role' => $history->actor?->role,
            'at' => $history->created_at,
            'context' => null,
            'id' => $history->id,
        ]);

        foreach ($processing->documents as $document) {
            foreach ($document->draftHistories as $history) {
                $events->push([
                    'title' => $history->revision === 1 ? 'Draft Created' : 'Draft Updated',
                    'actor' => $history->actor?->name ?? 'User unavailable',
                    'role' => $history->actor?->role,
                    'at' => $history->created_at,
                    'context' => $document->document_type->label().' · Revision '.$history->revision,
                    'id' => $history->id,
                ]);
            }
            foreach ($document->histories as $history) {
                $events->push([
                    'title' => $history->event->label(),
                    'actor' => $history->actor?->name ?? 'System',
                    'role' => $history->actor?->role,
                    'at' => $history->created_at,
                    'context' => $document->document_type->label(),
                    'id' => $history->id,
                ]);
            }
            foreach ($document->uploadHistories as $history) {
                $events->push([
                    'title' => match ($history->event) {
                        'draft_uploaded' => 'Draft File Uploaded',
                        'draft_replaced' => 'Draft File Replaced',
                        'final_uploaded' => 'Final File Uploaded',
                        default => str($history->event)->replace('_', ' ')->title()->toString(),
                    },
                    'actor' => $history->actor?->name ?? 'System',
                    'role' => $history->actor?->role,
                    'at' => $history->created_at,
                    'context' => $document->document_type->label().' · Version '.$history->version_number,
                    'id' => $history->id,
                ]);
            }
        }

        return self::ordered($events);
    }

    public static function pswdo(PswdoEnrollment $enrollment, ?PswdoEnrollmentDocumentDraft $interview = null): Collection
    {
        $events = collect([[
            'title' => 'Enrollment Created',
            'actor' => 'System',
            'role' => null,
            'at' => $enrollment->created_at,
            'context' => null,
            'id' => 0,
        ]]);

        foreach ($enrollment->documents->filter->isConfirmedFinal() as $document) {
            $events->push([
                'title' => 'Final File Uploaded',
                'actor' => $document->uploader?->name ?? 'User unavailable',
                'role' => $document->uploader?->role,
                'at' => $document->uploaded_at,
                'context' => $document->document_type->workspaceLabel(),
                'id' => $document->id,
            ]);
        }

        if ($interview) {
            $logs = AuditLog::query()->where('entity_type', PswdoEnrollmentDocumentDraft::class)
                ->where('entity_id', $interview->id)
                ->whereIn('action', ['pswdo_iif_workspace_saved', 'pswdo_iif_onlyoffice_saved', 'pswdo_pif_onlyoffice_saved'])
                ->with('user:id,name,role')->get();
            foreach ($logs as $log) {
                $sections = $log->new_values['sections'] ?? [];
                $version = $log->action === 'pswdo_pif_onlyoffice_saved' ? ($log->new_values['version'] ?? null) : null;
                $events->push([
                    'title' => $log->action === 'pswdo_iif_workspace_saved' ? 'Draft updated through Provincial Social Welfare and Development Office Workspace' : 'Document updated through OnlyOffice',
                    'actor' => $log->user?->name ?? 'User unavailable',
                    'role' => $log->user?->role,
                    'at' => $log->created_at,
                    'context' => $version ? 'Word version '.$version : ($sections === [] ? null : 'Updated: '.implode(', ', $sections)),
                    'download_url' => $version ? route('onlyoffice.drafts.download-docx', [
                        'scope' => 'pswdo-profiling-interview', 'entityId' => $enrollment->id, 'version' => $version,
                    ]) : null,
                    'id' => $log->id,
                ]);
            }
        }

        return self::ordered($events);
    }

    private static function ordered(Collection $events): Collection
    {
        return $events->sort(fn (array $a, array $b): int => ($a['at']?->getTimestamp() ?? PHP_INT_MAX) <=> ($b['at']?->getTimestamp() ?? PHP_INT_MAX)
            ?: $a['id'] <=> $b['id'])
            ->values();
    }
}
