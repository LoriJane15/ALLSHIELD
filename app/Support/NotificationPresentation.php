<?php

namespace App\Support;

use App\Models\Ib39FeaProcessing;
use App\Models\Implementation;
use App\Models\JapicCertificationProcessing;
use App\Models\PswdoEnrollment;
use App\Models\RcspForm;
use App\Models\RcspFormReview;
use App\Models\User;
use App\Notifications\JapicCertificationIntakeNotification;
use App\Services\WorkflowNotificationWriter as Workflow;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class NotificationPresentation
{
    private const ZONE = 'Asia/Manila';

    private const WORKFLOW_MODELS = [
        Workflow::ENROLLMENT => PswdoEnrollment::class,
        Workflow::FIREARMS => Ib39FeaProcessing::class,
        Workflow::SUBMISSION => RcspForm::class,
        Workflow::REVIEW => RcspFormReview::class,
        Workflow::ASSIGNMENT => Implementation::class,
        Workflow::DECISION => Implementation::class,
    ];

    public function ordered(User $user): MorphMany
    {
        $query = $user->notifications();
        // PostgreSQL sorts nulls first for descending order by default.
        $query->reorder()->orderByRaw('CASE WHEN created_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('created_at')->orderByDesc('id');

        return $query;
    }

    public function inbox(Request $request): array
    {
        if ($request->attributes->has('notification_inbox')) {
            return $request->attributes->get('notification_inbox');
        }

        $user = $request->user();
        try {
            $summary = $user->notifications()->reorder()
                ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN read_at IS NULL THEN 1 END) AS unread, MAX(updated_at) AS latest_update')
                ->first();
            $items = $this->items($this->ordered($user)->limit(8)->get(), $user);
            $counts = ['total' => (int) $summary->total, 'unread' => (int) $summary->unread];
            $counts['read'] = $counts['total'] - $counts['unread'];
            $revision = hash('sha256', serialize([$counts, $summary->latest_update, $items->map(fn ($item) => array_diff_key($item, ['created_human' => true]))->all()]));
            $inbox = ['items' => $items, 'counts' => $counts, 'revision' => $revision, 'failed' => false];
        } catch (Throwable $exception) {
            report($exception);
            $inbox = ['items' => collect(), 'counts' => ['total' => 0, 'unread' => 0, 'read' => 0], 'revision' => null, 'failed' => true];
        }

        $request->attributes->set('notification_inbox', $inbox);

        return $inbox;
    }

    public function items(Collection $notifications, User $user): Collection
    {
        $ids = $notifications->map(fn (DatabaseNotification $item) => $this->certificationId($item))->filter()->unique();
        $cases = $ids->isEmpty() || ! $user->hasRole('japic') ? collect() : JapicCertificationProcessing::query()
            ->whereKey($ids->all())
            ->whereHas('surfacedFormerRebel')
            ->select(['id', 'assigned_to'])
            ->get()->keyBy('id');

        $workflows = $notifications->filter(fn (DatabaseNotification $item) => isset(self::WORKFLOW_MODELS[$item->type]))
            ->groupBy('type')->map(fn (Collection $group, string $type) => $this->workflowRecords(
                $type, $group->map(fn (DatabaseNotification $item) => $this->workflowId($item))->filter()->unique()->values()->all(),
            ));

        return $notifications->map(function (DatabaseNotification $item) use ($cases, $user, $workflows): array {
            $data = $item->data ?? [];
            $case = $cases->get($this->certificationId($item));
            $canView = $case && Gate::forUser($user)->allows('view', $case);
            $record = $workflows->get($item->type)?->get($this->workflowId($item));
            $workflow = $record ? $this->workflowDetails($item->type, $record, $user, $data) : null;
            $restricted = (isset(self::WORKFLOW_MODELS[$item->type]) || $this->isCaseNotification($item)
                || isset($data['url']) || isset($data['route'])) && ! $canView && ! $workflow;
            $category = 'Information';
            $tone = 'info';
            $icon = 'mdi-bell-outline';
            $title = $this->text($data['title'] ?? $data['subject'] ?? null) ?: 'System notification';
            $message = $this->text($data['message'] ?? $data['body'] ?? null);
            $destination = route('notifications.index');

            if ($restricted) {
                $title = 'Notification details unavailable';
                $message = 'The related record is no longer available to your account.';
            } elseif ($canView) {
                $destination = route('japic.certifications.show', $case);
                $category = 'Action required';
                $tone = 'action';
                $icon = 'mdi-certificate';
                $reference = $this->text($data['fr_reference'] ?? null);
                $title = 'Certification case received';
                $message = ($reference !== '' ? 'Case '.$reference.'. ' : '').'Review the certification case.';
                foreach (['received_date' => 'Received', 'due_date' => 'Due'] as $field => $label) {
                    $date = $this->date($data[$field] ?? null, true);
                    if ($date) {
                        $message .= ' '.$label.' '.$date->format('F j, Y').'.';
                    }
                }
            } else {
                if ($workflow) {
                    $title = $workflow['title'];
                    $message = $workflow['message'];
                    $destination = route($workflow['route'], $workflow['parameter']);
                }
                [$category, $tone, $icon] = match ($workflow['severity'] ?? $data['severity'] ?? null) {
                    'success' => ['Successful action', 'success', 'mdi-check-circle-outline'],
                    'action' => ['Action required', 'action', 'mdi-alert-circle-outline'],
                    'critical' => ['Critical concern', 'critical', 'mdi-alert-circle-outline'],
                    'ongoing' => ['In progress', 'ongoing', 'mdi-progress-clock'],
                    default => [$category, $tone, $icon],
                };
            }

            $created = $this->date($item->getRawOriginal('created_at'));
            $now = CarbonImmutable::now(self::ZONE);
            $relative = match (true) {
                $created === null || $created > $now => null,
                $created->greaterThan($now->subMinute()) => 'Just now',
                $created->isSameDay($now->subDay()) => 'Yesterday',
                $created->isSameDay($now) => $created->diffForHumans($now, CarbonInterface::DIFF_RELATIVE_TO_NOW),
                default => null,
            };

            return [
                'id' => $item->id,
                'title' => $title,
                'message' => $message,
                'category' => $category,
                'tone' => $tone,
                'icon' => $icon,
                'is_unread' => $item->getRawOriginal('read_at') === null,
                'created_human' => $relative,
                'created_exact' => $created?->format('F j, Y \a\t g:i A'),
                'created_iso' => $created?->toIso8601String(),
                'destination' => $destination,
                'restricted' => $restricted,
            ];
        });
    }

    public function workflowRecords(string $type, array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $query = self::WORKFLOW_MODELS[$type]::query()->whereKey($ids);
        match ($type) {
            Workflow::ENROLLMENT => $query->with('surfacedFormerRebel'),
            Workflow::FIREARMS => $query->whereHas('surfacedFormerRebel', fn ($parent) => $parent->whereDoesntHave('cancellation'))
                ->with('surfacedFormerRebel'),
            Workflow::SUBMISSION => $query->with(['rcspBarangay.barangay', 'rcspBarangay.municipality', 'activity', 'phase']),
            Workflow::REVIEW => $query->with(['form.rcspBarangay.barangay', 'form.rcspBarangay.municipality', 'form.activity']),
            Workflow::ASSIGNMENT => $query,
            Workflow::DECISION => $query->with(['lguUser', 'responses.govAgency']),
        };

        return $query->get()->keyBy('id');
    }

    public function workflowDetails(string $type, Model $record, User $user, array $context, bool $delivering = false): ?array
    {
        if (! $user->is_active) {
            return null;
        }

        $gate = Gate::forUser($user);
        if ($type === Workflow::ENROLLMENT || $type === Workflow::FIREARMS) {
            $enrollment = $type === Workflow::ENROLLMENT;
            if ($gate->denies('view', $record)) {
                return null;
            }

            return $this->workflowMessage(
                $enrollment ? 'Enrollment Case Received' : 'Firearms, Explosives, and Ammunition Processing Available',
                $enrollment ? 'A Former Rebel case has been received for enrollment. Review the case and its enrollment requirements.'
                    : 'The required enrollment documents have been completed. The case is now available for firearms, explosives, and ammunition processing.',
                'action', $enrollment ? 'pswdo.enrollments.show' : 'ib39.fea.show', $record->id,
                [$record->surfacedFormerRebel?->reference_number],
            );
        }

        if ($type === Workflow::SUBMISSION || $type === Workflow::REVIEW) {
            $submitting = $type === Workflow::SUBMISSION;
            $form = $submitting ? $record : $record->form;
            $barangay = $form?->rcspBarangay;
            if (! $barangay || ! $user->hasRole($submitting ? 'admin' : 'lgu')
                || $gate->denies($submitting && $delivering ? 'review' : 'view', $barangay)) {
                return null;
            }
            if ($submitting && $delivering
                && ($form->status !== 'submitted' || (int) $form->phase?->number !== (int) $barangay->current_phase)) {
                return null;
            }

            [$title, $message, $severity] = $submitting
                ? ['Barangay Activity Submitted for Review', 'A Retooled Community Support Program barangay activity has been submitted and requires review.', 'action']
                : match ($record->status) {
                    'approved' => ['Barangay Activity Approved', 'The submitted barangay activity has been approved.', 'success'],
                    'disapproved' => ['Barangay Activity Requires Correction', 'The submitted barangay activity requires correction. Review the remarks and update the submission.', 'action'],
                    'to be complied' => ['Barangay Activity Requires Compliance', 'The submitted barangay activity requires additional compliance. Review the recorded requirements.', 'action'],
                    'to be conducted' => ['Barangay Activity Returned for Conduct', 'The barangay activity has been returned for conduct. Review the recorded instructions and required actions.', 'action'],
                    default => [null, null, null],
                };

            return $title === null ? null : $this->workflowMessage($title, $message, $severity,
                $submitting ? 'admin.rcsp.show' : 'lgu.monitoring.show', $barangay->id,
                [$barangay->barangay?->name, $barangay->municipality?->name, $form->activity?->description],
            );
        }

        if ($type === Workflow::ASSIGNMENT) {
            if (! $user->hasRole('gov_agency') || ! $user->gov_agency_id
                || (! $delivering && (int) ($context['agency_id'] ?? 0) !== (int) $user->gov_agency_id)
                || $record->status === 'not yet started' || ! $record->isAssignedToAgency($user->gov_agency_id)) {
                return null;
            }

            return $this->workflowMessage('Implementation Plan Assigned',
                'An Implementation Plan has been assigned to your agency. Review the plan and record your agency\'s decision.',
                'action', 'gov_agency.implan.show', $record->id, [$record->program ?: $record->issues],
            );
        }

        $agencyId = filter_var($context['agency_id'] ?? null, FILTER_VALIDATE_INT);
        $outcome = $context['outcome'] ?? null;
        if (! $user->hasRole('lgu') || $record->lgu_user_id !== $user->id || $user->municipality_id === null
            || $record->lguUser?->municipality_id !== $user->municipality_id
            || $user->municipality_id !== (int) ($context['municipality_id'] ?? 0)
            || ! $agencyId || ! $record->isAssignedToAgency($agencyId)
            || ! in_array($outcome, ['accepted', 'rejected'], true)) {
            return null;
        }

        $response = $record->responses->firstWhere('gov_agency_id', $agencyId);
        if (! $response) {
            return null;
        }

        $accepted = $outcome === 'accepted';

        return $this->workflowMessage(
            $accepted ? 'Implementation Plan Accepted by Agency' : 'Implementation Plan Rejected by Agency',
            $accepted ? 'A responsible government agency has accepted the assigned Implementation Plan.'
                : 'A responsible government agency has rejected the assigned Implementation Plan. Review the reason and determine the required next action.',
            $accepted ? 'success' : 'critical', 'lgu.implan.show', $record->id,
            [$record->program ?: $record->issues, $response->govAgency?->name],
        );
    }

    private function workflowMessage(string $title, string $message, string $severity, string $route, int $parameter, array $context): array
    {
        $labels = collect($context)->map(fn ($label) => Str::limit($this->text($label), 110))->filter();
        if ($labels->isNotEmpty()) {
            $message .= ' '.$labels->implode(' · ');
        }

        return compact('title', 'message', 'severity', 'route', 'parameter');
    }

    private function workflowId(DatabaseNotification $item): ?int
    {
        return filter_var($item->data['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    private function isCaseNotification(DatabaseNotification $item): bool
    {
        return $item->type === JapicCertificationIntakeNotification::class
            || isset($item->data['processing_id']) || isset($item->data['fr_reference']);
    }

    private function certificationId(DatabaseNotification $item): ?int
    {
        if ($item->type !== JapicCertificationIntakeNotification::class) {
            return null;
        }

        return filter_var($item->data['processing_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }

    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function date(mixed $value, bool $dateOnly = false): ?CarbonImmutable
    {
        $pattern = $dateOnly ? '/^\d{4}-\d{2}-\d{2}$/D'
            : '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:?\d{2})?$/D';
        if (! is_string($value) || ! preg_match($pattern, $value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($value, self::ZONE);
            $warnings = \DateTimeImmutable::getLastErrors();

            return $warnings ? null : $date->setTimezone(self::ZONE);
        } catch (Throwable) {
            return null;
        }
    }
}
