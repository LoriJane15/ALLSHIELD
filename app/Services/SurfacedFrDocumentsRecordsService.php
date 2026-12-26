<?php

namespace App\Services;

use App\Enums\Ib39FeaDocumentStatus;
use App\Enums\Ib39FeaOverallStatus;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\Ib39SurfacedFormerRebel;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use LogicException;

class SurfacedFrDocumentsRecordsService
{
    public function summaries(Ib39SurfacedFormerRebel $record): array
    {
        $this->assertRelationsLoaded($record);
        $certification = $record->japicCertificationProcessing;
        $enrollment = $record->pswdoEnrollment;
        $fea = $record->feaProcessing;
        $feaStatus = $fea?->overallStatus();

        return [
            'cdr' => [
                'label' => 'Custodial Debriefing Report',
                'status' => $record->cdr_status,
            ],
            'japic' => [
                'label' => 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification',
                'status' => $certification?->status->value ?? 'Not Available',
            ],
            'pswdo' => [
                'label' => 'Provincial Social Welfare and Development Office Enrollment Documents',
                'status' => $enrollment?->isCompleted() ? 'Completed' : ($enrollment ? 'Pending' : 'Not Available'),
            ],
            'fea' => [
                'label' => 'Firearms, Explosives, and Ammunition Processing Documents',
                'status' => $feaStatus?->value ?? ($record->possessed_firearms ? 'Not Available' : 'Not Applicable'),
            ],
            'assistance' => [
                'label' => 'Assistance Records',
                'status' => $feaStatus === Ib39FeaOverallStatus::Completed || $fea?->latestCompletion()->exists()
                    ? 'Firearms, Explosives, and Ammunition Completion Recorded'
                    : 'Not Available',
            ],
        ];
    }

    public function feaAssistanceRecord(Ib39SurfacedFormerRebel $record): ?array
    {
        $record->loadMissing('feaProcessing.documents');
        $fea = $record->feaProcessing;
        if (! $fea) {
            return null;
        }

        $fea->setRelation('surfacedFormerRebel', $record);
        $completion = $fea->latestCompletion()->first();
        if (! $completion && $fea->overallStatus() !== Ib39FeaOverallStatus::Completed) {
            return null;
        }

        $requiredDocuments = $fea->documents->where('is_required', true);
        $date = $completion?->created_at
            ?? ($requiredDocuments->contains('completed_at', null) ? null : $requiredDocuments->max('completed_at'));

        return $this->date($date, 'Completed');
    }

    public function cdrRecord(Ib39SurfacedFormerRebel $record): array
    {
        $this->assertCdrLoaded($record);
        $cdr = $record->cdrProcessing;
        $final = $record->hasCompletedCdrWithCurrentFinalDocument() ? $cdr->finalDocument : null;

        return [
            'cdrStatus' => $cdr?->status->value ?? 'Not Available',
            'cdr' => $cdr,
            'finalCdr' => $final,
            'canDownload' => $final !== null,
            'date' => $this->date($cdr?->completed_at, 'Completed', $final?->finalized_at, 'Finalized'),
        ];
    }

    public function pswdoRecords(
        Ib39SurfacedFormerRebel $record,
        callable $previewUrl,
        callable $downloadUrl,
    ): Collection {
        $this->assertPswdoLoaded($record);
        $enrollment = $record->pswdoEnrollment;
        if (! $enrollment) {
            return collect();
        }

        return collect(PswdoEnrollmentDocumentType::cases())
            ->map(function (PswdoEnrollmentDocumentType $type) use ($enrollment, $previewUrl, $downloadUrl): ?array {
                $document = $enrollment->documents->firstWhere('document_type', $type);
                if (! $document || ! $document->isConfirmedFinal()) {
                    return null;
                }

                return [
                    'label' => $type->label(),
                    'date' => $this->date($document->uploaded_at, 'Uploaded'),
                    'previewUrl' => $previewUrl($enrollment, $document),
                    'downloadUrl' => $downloadUrl($enrollment, $document),
                ];
            })
            ->filter()
            ->values();
    }

    public function feaRecords(Ib39SurfacedFormerRebel $record, callable $previewUrl, callable $downloadUrl): Collection
    {
        $this->assertFeaLoaded($record);
        $fea = $record->feaProcessing;
        if (! $fea) {
            return collect();
        }

        return $this->availableFeaDocuments($record)->map(function ($document) use ($fea, $previewUrl, $downloadUrl): array {
            $versions = collect([$document->currentFinalVersion])->filter()->map(fn ($version): array => [
                'label' => $version->slot->label(),
                'date' => $this->date($version->created_at, 'Uploaded'),
                'previewUrl' => $previewUrl($fea, $document, $version),
                'downloadUrl' => $downloadUrl($fea, $document, $version),
            ])->values();

            if ($document->status === Ib39FeaDocumentStatus::Completed
                && $versions->isEmpty()
                && $document->document_type->hasDraftEditor()
                && $document->draft_data !== null) {
                $versions->push([
                    'label' => 'Official Draft Preview',
                    'date' => $this->date($document->draft_saved_at, 'Saved'),
                    'previewUrl' => $previewUrl($fea, $document, null),
                    'downloadUrl' => null,
                ]);
            }

            return [
                'label' => $document->document_type->label(),
                'status' => $document->status->value,
                'versions' => $versions,
            ];
        })->values();
    }

    public function certificationRecord(Ib39SurfacedFormerRebel $record): array
    {
        $this->assertCertificationLoaded($record);
        $certification = $record->japicCertificationProcessing;
        $final = $record->hasCompletedJapicCertificationWithCurrentFinalDocument() ? $certification->currentFinalVersion : null;

        return [
            'certificationStatus' => $certification?->status->value ?? 'Not Available',
            'certification' => $certification,
            'finalCertification' => $final,
            'date' => $this->date($certification?->completed_at, 'Completed', $final?->uploaded_at, 'Uploaded'),
        ];
    }

    private function date(
        ?DateTimeInterface $primary,
        string $primaryLabel,
        ?DateTimeInterface $fallback = null,
        ?string $fallbackLabel = null,
    ): array {
        $date = $primary ?? $fallback;
        if (! $date) {
            return ['label' => null, 'value' => 'Date unavailable'];
        }

        return [
            'label' => $primary ? $primaryLabel : $fallbackLabel,
            'value' => $date->format('F d, Y · h:i A'),
        ];
    }

    private function availableFeaDocuments(Ib39SurfacedFormerRebel $record): Collection
    {
        return $record->feaProcessing?->documents->filter(fn ($document): bool => $document->status === Ib39FeaDocumentStatus::Completed)->values() ?? collect();
    }

    private function assertRelationsLoaded(Ib39SurfacedFormerRebel $record): void
    {
        $this->assertCdrLoaded($record);
        $this->assertFeaLoaded($record);
        $this->assertCertificationLoaded($record);
        $this->assertPswdoLoaded($record);
    }

    private function assertCdrLoaded(Ib39SurfacedFormerRebel $record): void
    {
        $this->assertLoaded($record, 'cdrProcessing');
        if ($record->cdrProcessing) {
            $this->assertLoaded($record->cdrProcessing, 'finalDocument');
        }
    }

    private function assertFeaLoaded(Ib39SurfacedFormerRebel $record): void
    {
        $this->assertLoaded($record, 'feaProcessing');
        if (! $record->feaProcessing) {
            return;
        }
        $this->assertLoaded($record->feaProcessing, 'documents');
        foreach ($record->feaProcessing->documents as $document) {
            foreach (['currentFinalVersion', 'currentDraftVersion', 'currentSupportingPhotoVersion', 'currentSurrenderedPhotoVersion'] as $relation) {
                $this->assertLoaded($document, $relation);
            }
        }
    }

    private function assertCertificationLoaded(Ib39SurfacedFormerRebel $record): void
    {
        $this->assertLoaded($record, 'japicCertificationProcessing');
        if ($record->japicCertificationProcessing) {
            $this->assertLoaded($record->japicCertificationProcessing, 'currentFinalVersion');
        }
    }

    private function assertPswdoLoaded(Ib39SurfacedFormerRebel $record): void
    {
        $this->assertLoaded($record, 'pswdoEnrollment');
        if ($record->pswdoEnrollment) {
            $this->assertLoaded($record->pswdoEnrollment, 'documents');
        }
    }

    private function assertLoaded(Model $model, string $relation): void
    {
        if (! $model->relationLoaded($relation)) {
            throw new LogicException("The {$relation} relation must be eager loaded before building Documents/Records data.");
        }
    }
}
