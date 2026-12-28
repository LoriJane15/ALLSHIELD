<?php

namespace App\Services;

use App\Enums\Ib39FeaDocumentType;
use App\Enums\JapicCertificationStatus;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\ChatConversation;
use App\Models\ChatMessageDocumentReference;
use App\Models\Ib39CdrFinalDocument;
use App\Models\Ib39FeaDocumentVersion;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\JapicCertificationDocumentVersion;
use App\Models\PswdoEnrollmentDocument;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChatDocumentReferenceService
{
    private const PAGE_SIZE = 20;

    private const CANDIDATE_BUDGET = 60;

    private const PREVIEW_ROLES = ['39th_ib', 'japic', 'pswdo'];

    private const CDR_LABEL = 'Custodial Debriefing Report';

    private const CERTIFICATION_LABEL = 'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification';

    public const TYPE_CDR = 'cdr_final_document';

    public const TYPE_JAPIC = 'japic_certification_document_version';

    public const TYPE_PSWDO = 'pswdo_enrollment_document';

    public const TYPE_FEA = 'fea_document_version';

    public const TYPES = [
        self::TYPE_CDR,
        self::TYPE_JAPIC,
        self::TYPE_PSWDO,
        self::TYPE_FEA,
    ];

    public const EAGER_LOADS = [
        'documentReference.cdrFinalDocument.processing.surfacedFormerRebel.pswdoEnrollment',
        'documentReference.cdrFinalDocument.processing.surfacedFormerRebel.japicCertificationProcessing',
        'documentReference.japicDocumentVersion.processing.surfacedFormerRebel.pswdoEnrollment',
        'documentReference.pswdoEnrollmentDocument.enrollment.surfacedFormerRebel.japicCertificationProcessing',
        'documentReference.feaDocumentVersion.document',
        'documentReference.feaDocumentVersion.processing.surfacedFormerRebel.pswdoEnrollment',
        'documentReference.feaDocumentVersion.processing.surfacedFormerRebel.japicCertificationProcessing',
    ];

    public function canOfferPicker(User $actor, User $receiver): bool
    {
        return in_array($actor->role, self::PREVIEW_ROLES, true)
            && in_array($receiver->role, self::PREVIEW_ROLES, true);
    }

    public function search(ChatConversation $conversation, User $actor, string $term, ?string $cursor): array
    {
        $term = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $term)));
        $scope = [$actor->getKey(), $conversation->getKey(), hash('sha256', $term)];
        [$source, $after] = $this->searchPosition($cursor, $scope);
        $receiver = $this->receiver($conversation, $actor);
        $items = [];
        $remaining = self::CANDIDATE_BUDGET;

        if (! $receiver?->is_active || ! $this->canOfferPicker($actor, $receiver)) {
            return ['items' => [], 'next_cursor' => null];
        }

        for (; $source < count(self::TYPES); $source++, $after = 0) {
            $type = self::TYPES[$source];
            $candidates = $this->searchCandidates($type, $receiver, $term)
                ->where('id', '>', $after)->orderBy('id')->limit($remaining + 1)->get();

            foreach ($candidates as $target) {
                if ($remaining === 0 || count($items) === self::PAGE_SIZE) {
                    return [
                        'items' => $items,
                        'next_cursor' => Crypt::encryptString(json_encode([$scope, $source, $after], JSON_THROW_ON_ERROR)),
                    ];
                }

                $remaining--;
                $after = $target->getKey();
                if ($this->isShareable($target, $actor, $receiver)) {
                    $items[] = [
                        'value' => $type.':'.$after,
                        'reference' => $this->parentRecord($target)->reference_number,
                        'document' => $this->documentLabel($target),
                    ];
                }
            }
        }

        return ['items' => $items, 'next_cursor' => null];
    }

    private function searchPosition(?string $cursor, array $scope): array
    {
        if ($cursor === null) {
            return [0, 0];
        }

        try {
            $position = json_decode(Crypt::decryptString($cursor), true);
        } catch (DecryptException) {
            $position = null;
        }

        if (is_array($position) && ($position[0] ?? null) === $scope
            && is_int($position[1] ?? null) && isset(self::TYPES[$position[1]])
            && is_int($position[2] ?? null) && $position[2] >= 0) {
            return [$position[1], $position[2]];
        }

        throw ValidationException::withMessages(['cursor' => 'The search continuation is invalid.']);
    }

    private function searchCandidates(string $type, User $receiver, string $term): Builder
    {
        $parent = $type === self::TYPE_PSWDO ? 'enrollment.surfacedFormerRebel' : 'processing.surfacedFormerRebel';
        $query = $this->documentQuery($type)->whereHas($parent);
        if ($type === self::TYPE_CDR) {
            $query->where(function (Builder $query) use ($receiver): void {
                $query->where('created_by', $receiver->getKey())
                    ->orWhereHas('processing', fn (Builder $processing) => $processing->where('completed_by', $receiver->getKey()));
            });
        } elseif ($type === self::TYPE_JAPIC) {
            $query->where(function (Builder $query) use ($receiver): void {
                $query->where('uploaded_by', $receiver->getKey())
                    ->orWhereHas('processing', fn (Builder $processing) => $processing
                        ->where('assigned_to', $receiver->getKey())
                        ->orWhere('completed_by', $receiver->getKey()));
            })->whereHas('processing', fn (Builder $processing) => $processing
                ->where('status', JapicCertificationStatus::Completed->value)
                ->whereColumn('current_final_version_id', $query->qualifyColumn('id')));
        } else {
            $query->where('uploaded_by', $receiver->getKey());
        }

        $groupLabel = mb_strtolower(match ($type) {
            self::TYPE_CDR => self::CDR_LABEL,
            self::TYPE_JAPIC => self::CERTIFICATION_LABEL,
            self::TYPE_PSWDO => 'Enrollment',
            self::TYPE_FEA => 'Firearms, Explosives, and Ammunition',
        });
        $documentTypes = match ($type) {
            self::TYPE_PSWDO => PswdoEnrollmentDocumentType::cases(),
            self::TYPE_FEA => Ib39FeaDocumentType::cases(),
            default => [],
        };

        foreach ($term === '' ? [] : array_unique(explode(' ', $term)) as $word) {
            if (str_contains($groupLabel, $word)) {
                continue;
            }

            $matchingTypes = collect($documentTypes)
                ->filter(fn ($documentType) => str_contains(mb_strtolower($documentType->label()), $word))
                ->map(fn ($documentType) => $documentType->value)->all();
            $pattern = '%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

            $query->where(function (Builder $query) use ($parent, $pattern, $type, $matchingTypes): void {
                $query->whereHas($parent, fn (Builder $record) => $record
                    ->whereRaw("LOWER(reference_number) LIKE ? ESCAPE '!'", [$pattern]));
                if ($matchingTypes !== []) {
                    if ($type === self::TYPE_FEA) {
                        $query->orWhereHas('document', fn (Builder $document) => $document->whereIn('document_type', $matchingTypes));
                    } else {
                        $query->orWhereIn('document_type', $matchingTypes);
                    }
                }
            });
        }

        return $query;
    }

    private function documentQuery(string $type): Builder
    {
        return match ($type) {
            self::TYPE_CDR => Ib39CdrFinalDocument::query()
                ->with(['processing.surfacedFormerRebel.pswdoEnrollment', 'processing.surfacedFormerRebel.japicCertificationProcessing']),
            self::TYPE_JAPIC => JapicCertificationDocumentVersion::query()
                ->with('processing.surfacedFormerRebel.pswdoEnrollment'),
            self::TYPE_PSWDO => PswdoEnrollmentDocument::query()
                ->with('enrollment.surfacedFormerRebel.japicCertificationProcessing'),
            self::TYPE_FEA => Ib39FeaDocumentVersion::query()->with([
                'document',
                'processing.surfacedFormerRebel.pswdoEnrollment',
                'processing.surfacedFormerRebel.japicCertificationProcessing',
            ]),
        };
    }

    private function isShareable(Model $target, User $actor, User $receiver): bool
    {
        return $this->isCanonical($target)
            && $this->responsible($target, $receiver)
            && $this->canPreview($actor, $target)
            && $this->canPreview($receiver, $target);
    }

    public function resolveForSend(
        ChatConversation $conversation,
        User $actor,
        ?string $selection,
        Collection $participants,
    ): ?array {
        if ($selection === null) {
            return null;
        }

        [$type, $id] = array_pad(explode(':', $selection, 2), 2, null);
        if (! in_array($type, self::TYPES, true) || ! ctype_digit((string) $id) || (int) $id < 1) {
            $this->unavailable();
        }

        $receiverId = $conversation->user_one_id === $actor->getKey()
            ? $conversation->user_two_id
            : $conversation->user_one_id;
        $receiver = $participants->get($receiverId);
        if (! $receiver instanceof User || ! $receiver->is_active) {
            $this->unavailable();
        }

        $target = $this->find($type, (int) $id);
        if (! $target || ! $this->isShareable($target, $actor, $receiver)) {
            $this->unavailable();
        }

        return [$this->columnFor($type) => $target->getKey()];
    }

    public function present(?ChatMessageDocumentReference $reference, User $viewer): ?array
    {
        if (! $reference) {
            return null;
        }

        $target = $this->target($reference);
        if (! $target || ! $this->isCanonical($target) || ! $this->canPreview($viewer, $target)) {
            return [
                'available' => false,
                'label' => 'Referenced document unavailable',
                'preview_url' => null,
            ];
        }

        $url = $this->previewUrl($target, $viewer);
        if ($url === null) {
            return [
                'available' => false,
                'label' => 'Referenced document unavailable',
                'preview_url' => null,
            ];
        }

        return [
            'available' => true,
            'label' => $this->label($target),
            'preview_url' => $url,
        ];
    }

    private function find(string $type, int $id): ?Model
    {
        return $this->documentQuery($type)->find($id);
    }

    private function receiver(ChatConversation $conversation, User $actor): ?User
    {
        $conversation->loadMissing(['userOne', 'userTwo']);

        return $conversation->user_one_id === $actor->getKey()
            ? $conversation->userTwo
            : ($conversation->user_two_id === $actor->getKey() ? $conversation->userOne : null);
    }

    private function responsible(Model $target, User $receiver): bool
    {
        $id = $receiver->getKey();

        return match (true) {
            $target instanceof Ib39CdrFinalDocument => $target->created_by === $id
                || $target->processing?->completed_by === $id,
            $target instanceof JapicCertificationDocumentVersion => $target->uploaded_by === $id
                || $target->processing?->assigned_to === $id
                || $target->processing?->completed_by === $id,
            $target instanceof PswdoEnrollmentDocument => $target->uploaded_by === $id,
            $target instanceof Ib39FeaDocumentVersion => $target->uploaded_by === $id,
            default => false,
        };
    }

    private function isCanonical(Model $target): bool
    {
        if ($this->parentRecord($target) === null) {
            return false;
        }

        return match (true) {
            $target instanceof Ib39CdrFinalDocument, $target instanceof PswdoEnrollmentDocument => true,
            $target instanceof JapicCertificationDocumentVersion => $target->processing->status === JapicCertificationStatus::Completed
                && $target->processing->current_final_version_id === $target->getKey(),
            $target instanceof Ib39FeaDocumentVersion => $target->document !== null
                && $target->fea_processing_id === $target->document->fea_processing_id,
            default => false,
        };
    }

    private function canPreview(User $user, Model $target): bool
    {
        return $user->is_active && Gate::forUser($user)->allows('preview', $target);
    }

    private function target(ChatMessageDocumentReference $reference): ?Model
    {
        return match (true) {
            $reference->ib39_cdr_final_document_id !== null => $reference->cdrFinalDocument,
            $reference->japic_certification_document_version_id !== null => $reference->japicDocumentVersion,
            $reference->pswdo_enrollment_document_id !== null => $reference->pswdoEnrollmentDocument,
            $reference->ib39_fea_document_version_id !== null => $reference->feaDocumentVersion,
            default => null,
        };
    }

    private function parentRecord(Model $target): ?Ib39SurfacedFormerRebel
    {
        return $target instanceof PswdoEnrollmentDocument
            ? $target->enrollment?->surfacedFormerRebel
            : $target->processing?->surfacedFormerRebel;
    }

    private function columnFor(string $type): string
    {
        return match ($type) {
            self::TYPE_CDR => 'ib39_cdr_final_document_id',
            self::TYPE_JAPIC => 'japic_certification_document_version_id',
            self::TYPE_PSWDO => 'pswdo_enrollment_document_id',
            self::TYPE_FEA => 'ib39_fea_document_version_id',
        };
    }

    private function label(Model $target): string
    {
        return $this->parentRecord($target)->reference_number.' '.$this->documentLabel($target);
    }

    private function documentLabel(Model $target): string
    {
        return match (true) {
            $target instanceof Ib39CdrFinalDocument => self::CDR_LABEL,
            $target instanceof JapicCertificationDocumentVersion => self::CERTIFICATION_LABEL,
            $target instanceof PswdoEnrollmentDocument => $target->document_type->label(),
            $target instanceof Ib39FeaDocumentVersion => $target->document->document_type->label(),
        };
    }

    private function previewUrl(Model $target, User $viewer): ?string
    {
        $role = $viewer->role;

        return match (true) {
            $target instanceof Ib39CdrFinalDocument => match ($role) {
                '39th_ib' => route('ib39.cdr.documents.preview', $target->processing),
                'japic' => route('japic.cdr.documents.preview', $target->processing),
                'pswdo' => route('pswdo.cdr.documents.preview', $target->processing),
                default => null,
            },
            $target instanceof JapicCertificationDocumentVersion => match ($role) {
                '39th_ib' => route('ib39.japic-certifications.document-versions.preview', [$target->processing, $target]),
                'japic' => route('japic.certifications.document-versions.preview', [$target->processing, $target]),
                'pswdo' => route('pswdo.japic.document-versions.preview', [$target->processing, $target]),
                default => null,
            },
            $target instanceof PswdoEnrollmentDocument => match ($role) {
                '39th_ib' => route('ib39.pswdo-enrollment-documents.preview', [$target->enrollment, $target]),
                'japic' => route('japic.pswdo-enrollment-documents.preview', [$target->enrollment, $target]),
                'pswdo' => route('pswdo.enrollments.documents.preview', [$target->enrollment, $target]),
                default => null,
            },
            $target instanceof Ib39FeaDocumentVersion => match ($role) {
                '39th_ib' => route('ib39.fea.documents.versions.preview', [$target->processing, $target->document, $target]),
                'japic' => route('japic.fea.documents.versions.preview', [$target->processing, $target->document, $target]),
                'pswdo' => route('pswdo.fea.documents.versions.preview', [$target->processing, $target->document, $target]),
                default => null,
            },
            default => null,
        };
    }

    private function unavailable(): never
    {
        throw ValidationException::withMessages([
            'document_reference' => 'The selected document reference is unavailable.',
        ]);
    }
}
