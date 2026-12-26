<?php

namespace App\Services;

use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaOverallStatus;
use App\Enums\JapicCertificationStatus;
use App\Models\Ib39SurfacedFormerRebel;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class SurfacedFrProgressTimelineService
{
    /**
     * @return array<int, array{key: string, label: string, state: string, status: string, description: string, is_current: bool}>
     */
    public function timeline(Ib39SurfacedFormerRebel $record): array
    {
        $this->assertRequiredRelationsLoaded($record);

        $cdrCompleted = $record->hasCompletedCdrWithCurrentFinalDocument();
        $japicCompleted = $record->hasCompletedJapicCertificationWithCurrentFinalDocument();
        $pswdoCompleted = $record->pswdoEnrollment?->isCompleted() ?? false;
        $feaCompleted = $record->possessed_firearms
            && $record->feaProcessing?->overallStatus() === Ib39FeaOverallStatus::Completed;
        $feaNotApplicable = ! $record->possessed_firearms;

        return $this->markCurrentPhase([
            $this->cdrPhase($record, $cdrCompleted),
            $this->japicPhase($record, $cdrCompleted, $japicCompleted),
            $this->pswdoPhase($record, $japicCompleted, $pswdoCompleted),
            $this->feaPhase($record, $pswdoCompleted, $feaCompleted, $feaNotApplicable),
            $this->reintegrationPhase(
                $record,
                $cdrCompleted && $japicCompleted && $pswdoCompleted && ($feaCompleted || $feaNotApplicable),
            ),
        ]);
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function cdrPhase(Ib39SurfacedFormerRebel $record, bool $completed): array
    {
        if ($completed) {
            return $this->phase('cdr', 'Custodial Debriefing Report', 'completed', 'Completed', 'Completed Custodial Debriefing Report with a valid current final document.');
        }
        if ($record->cancellation) {
            return $this->cancelledPhase('cdr', 'Custodial Debriefing Report');
        }

        $status = $record->cdrProcessing?->status;

        return match ($status) {
            Ib39CdrStatus::Completed => $this->unavailablePhase('cdr', 'Custodial Debriefing Report', 'The completed Custodial Debriefing Report does not have a valid owned current final document.'),
            Ib39CdrStatus::Ongoing => $this->phase('cdr', 'Custodial Debriefing Report', 'ongoing', 'Ongoing', 'Custodial Debriefing Report processing is in progress.'),
            default => $this->phase('cdr', 'Custodial Debriefing Report', 'pending', 'Pending', 'Custodial Debriefing Report processing has not been completed.'),
        };
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function japicPhase(Ib39SurfacedFormerRebel $record, bool $cdrCompleted, bool $completed): array
    {
        if ($completed) {
            return $this->phase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification', 'completed', 'Completed', 'Completed certification with a valid owned final signed document.');
        }
        if (! $cdrCompleted) {
            return $this->lockedPhase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification');
        }
        if ($record->cancellation || $record->japicCertificationProcessing?->status === JapicCertificationStatus::Cancelled) {
            return $this->cancelledPhase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification');
        }

        $status = $record->japicCertificationProcessing?->status;

        return match ($status) {
            JapicCertificationStatus::Completed => $this->unavailablePhase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification', 'The completed certification does not have a valid owned final signed document.'),
            JapicCertificationStatus::Drafting,
            JapicCertificationStatus::ForSigning,
            JapicCertificationStatus::AwaitingFinalUpload => $this->phase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification', 'ongoing', 'Ongoing', "Certification is currently {$status->value}."),
            JapicCertificationStatus::Pending => $this->phase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification', 'pending', 'Pending', 'Certification processing has not started.'),
            default => $this->unavailablePhase('japic', 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification', 'No certification workflow is available for the completed Custodial Debriefing Report.'),
        };
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function pswdoPhase(Ib39SurfacedFormerRebel $record, bool $japicCompleted, bool $completed): array
    {
        if ($completed) {
            return $this->phase('pswdo', 'Provincial Social Welfare and Development Office Enrollment', 'completed', 'Completed', 'All four required final signed enrollment documents are available.');
        }
        if (! $japicCompleted) {
            return $this->lockedPhase('pswdo', 'Provincial Social Welfare and Development Office Enrollment');
        }
        if ($record->cancellation) {
            return $this->cancelledPhase('pswdo', 'Provincial Social Welfare and Development Office Enrollment');
        }
        if (! $record->pswdoEnrollment) {
            return $this->phase('pswdo', 'Provincial Social Welfare and Development Office Enrollment', 'not-started', 'Not Started', 'No Provincial Social Welfare and Development Office enrollment workflow is available yet.');
        }

        $completedCount = $record->pswdoEnrollment->completedDocumentCount();

        return $completedCount > 0
            ? $this->phase('pswdo', 'Provincial Social Welfare and Development Office Enrollment', 'ongoing', 'Ongoing', "{$completedCount} of 4 required final signed documents are available.")
            : $this->phase('pswdo', 'Provincial Social Welfare and Development Office Enrollment', 'pending', 'Pending', 'No required final signed enrollment document is available yet.');
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function feaPhase(
        Ib39SurfacedFormerRebel $record,
        bool $pswdoCompleted,
        bool $completed,
        bool $notApplicable,
    ): array {
        if ($notApplicable) {
            return $this->phase('fea', 'Firearms, Explosives, and Ammunition Processing', 'not-applicable', 'Not Applicable', 'The surfaced Former Rebel is recorded as not possessing firearms.');
        }
        if ($completed) {
            return $this->phase('fea', 'Firearms, Explosives, and Ammunition Processing', 'completed', 'Completed', 'All required Firearms, Explosives, and Ammunition documents have the authoritative completed status.');
        }
        if (! $pswdoCompleted) {
            return $this->lockedPhase('fea', 'Firearms, Explosives, and Ammunition Processing');
        }
        if ($record->cancellation) {
            return $this->cancelledPhase('fea', 'Firearms, Explosives, and Ammunition Processing');
        }
        if (! $record->feaProcessing) {
            return $this->unavailablePhase('fea', 'Firearms, Explosives, and Ammunition Processing', 'No Firearms, Explosives, and Ammunition processing workflow is available for this firearms record.');
        }

        return match ($record->feaProcessing->overallStatus()) {
            Ib39FeaOverallStatus::ForCompliance => $this->phase('fea', 'Firearms, Explosives, and Ammunition Processing', 'ongoing', 'For Compliance', 'One or more required Firearms, Explosives, and Ammunition documents require compliance.'),
            Ib39FeaOverallStatus::Processing => $this->phase('fea', 'Firearms, Explosives, and Ammunition Processing', 'ongoing', 'Ongoing', 'Firearms, Explosives, and Ammunition document processing is in progress.'),
            Ib39FeaOverallStatus::Pending,
            Ib39FeaOverallStatus::ReadyForProcessing => $this->phase('fea', 'Firearms, Explosives, and Ammunition Processing', 'pending', 'Pending', 'Required Firearms, Explosives, and Ammunition document processing is not complete.'),
            default => $this->unavailablePhase('fea', 'Firearms, Explosives, and Ammunition Processing', 'The Firearms, Explosives, and Ammunition workflow does not have an available completion state.'),
        };
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function reintegrationPhase(Ib39SurfacedFormerRebel $record, bool $prerequisitesCompleted): array
    {
        if (! $prerequisitesCompleted) {
            return $this->lockedPhase('reintegration', 'Reintegration');
        }
        if ($record->cancellation) {
            return $this->cancelledPhase('reintegration', 'Reintegration');
        }

        return $this->phase(
            'reintegration',
            'Reintegration',
            'not-started',
            'Not Started',
            'No authoritative surfaced Former Rebel reintegration workflow is currently available.',
        );
    }

    /**
     * @param  array<int, array{key: string, label: string, state: string, status: string, description: string, is_current: bool}>  $phases
     * @return array<int, array{key: string, label: string, state: string, status: string, description: string, is_current: bool}>
     */
    private function markCurrentPhase(array $phases): array
    {
        $hasCurrentPhase = false;

        foreach ($phases as &$phase) {
            if (in_array($phase['state'], ['completed', 'not-applicable'], true)) {
                continue;
            }
            if (! $hasCurrentPhase) {
                $phase['is_current'] = true;
                $hasCurrentPhase = true;

                continue;
            }

            $phase = $this->lockedPhase($phase['key'], $phase['label']);
        }
        unset($phase);

        return $phases;
    }

    private function assertRequiredRelationsLoaded(Ib39SurfacedFormerRebel $record): void
    {
        foreach (['cdrProcessing', 'japicCertificationProcessing', 'pswdoEnrollment', 'feaProcessing', 'cancellation'] as $relation) {
            $this->assertRelationLoaded($record, $relation);
        }

        if ($record->cdrProcessing) {
            $this->assertRelationLoaded($record->cdrProcessing, 'finalDocument');
        }
        if ($record->japicCertificationProcessing) {
            $this->assertRelationLoaded($record->japicCertificationProcessing, 'currentFinalVersion');
        }
        if ($record->pswdoEnrollment) {
            $this->assertRelationLoaded($record->pswdoEnrollment, 'documents');
        }
        if ($record->feaProcessing) {
            $this->assertRelationLoaded($record->feaProcessing, 'documents');
        }
    }

    private function assertRelationLoaded(Model $model, string $relation): void
    {
        if (! $model->relationLoaded($relation)) {
            throw new LogicException("The {$relation} relation must be eager loaded before building surfaced-FR progress.");
        }
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function phase(string $key, string $label, string $state, string $status, string $description): array
    {
        return compact('key', 'label', 'state', 'status', 'description') + ['is_current' => false];
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function lockedPhase(string $key, string $label): array
    {
        return $this->phase($key, $label, 'locked', 'Locked', 'Complete the preceding applicable phase first.');
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function cancelledPhase(string $key, string $label): array
    {
        return $this->phase($key, $label, 'cancelled', 'Cancelled', 'Processing stopped because the surfaced Former Rebel was cancelled.');
    }

    /** @return array{key: string, label: string, state: string, status: string, description: string, is_current: bool} */
    private function unavailablePhase(string $key, string $label, string $description): array
    {
        return $this->phase($key, $label, 'unavailable', 'Unavailable', $description);
    }
}
