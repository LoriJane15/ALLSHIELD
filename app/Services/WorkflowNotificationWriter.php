<?php

namespace App\Services;

use App\Contracts\Ib39FeaReadiness;
use App\Models\PswdoEnrollment;
use App\Models\User;
use App\Support\NotificationPresentation;
use Illuminate\Support\Facades\DB;
use Throwable;

class WorkflowNotificationWriter
{
    public const ENROLLMENT = 'workflow.enrollment_received';

    public const FIREARMS = 'workflow.firearms_ready';

    public const SUBMISSION = 'workflow.barangay_activity_submitted';

    public const REVIEW = 'workflow.barangay_activity_reviewed';

    public const ASSIGNMENT = 'workflow.implementation_plan_assigned';

    public const DECISION = 'workflow.implementation_plan_decided';

    public function __construct(private readonly NotificationPresentation $presentation) {}

    public function afterCommit(string $type, int|string $event, int $recordId, array $context = [], ?int $actorId = null): void
    {
        DB::afterCommit(function () use ($type, $event, $recordId, $context, $actorId): void {
            try {
                if ($type === self::FIREARMS) {
                    // The enrollment identifies the event; the inbox links to its processing record.
                    $parent = PswdoEnrollment::find($recordId)?->surfacedFormerRebel;
                    $record = $parent && app(Ib39FeaReadiness::class)->isReady($parent) ? $parent->feaProcessing : null;
                    $record?->setRelation('surfacedFormerRebel', $parent);
                } else {
                    $record = $this->presentation->workflowRecords($type, [$recordId])->get($recordId);
                }
                if (! $record) {
                    return;
                }

                $recipients = User::query()->where('is_active', true)->where('role', match ($type) {
                    self::ENROLLMENT => 'pswdo',
                    self::FIREARMS => '39th_ib',
                    self::SUBMISSION => 'admin',
                    self::REVIEW, self::DECISION => 'lgu',
                    self::ASSIGNMENT => 'gov_agency',
                });
                match ($type) {
                    self::REVIEW => $recipients->where('municipality_id', $record->form?->rcspBarangay?->municipality_id),
                    self::DECISION => $recipients->whereKey($record->lgu_user_id),
                    self::ASSIGNMENT => $recipients->whereIn('gov_agency_id', $context['agency_ids'] ?? []),
                    default => null,
                };
                if ($actorId !== null) {
                    $recipients->whereKeyNot($actorId);
                }

                $recipients->eachById(function (User $recipient) use ($type, $event, $record, $context): void {
                    try {
                        $details = $this->presentation->workflowDetails($type, $record, $recipient, $context, delivering: true);
                        if ($details === null) {
                            return;
                        }

                        $data = [
                            'record_id' => $record->getKey(),
                            'title' => $details['title'],
                            'message' => $details['message'],
                            'severity' => $details['severity'],
                            'route' => $details['route'],
                        ] + match ($type) {
                            self::ASSIGNMENT => ['agency_id' => $recipient->gov_agency_id],
                            self::DECISION => $context,
                            default => [],
                        };
                        $now = now();
                        DB::table('notifications')->insertOrIgnore([
                            'id' => $this->notificationId($type, $event, $recipient->id),
                            'type' => $type,
                            'notifiable_type' => $recipient->getMorphClass(),
                            'notifiable_id' => $recipient->getKey(),
                            'data' => json_encode($data, JSON_THROW_ON_ERROR),
                            'read_at' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    } catch (Throwable $exception) {
                        $this->logDeliveryFailure($type, $exception, $recipient->id);
                    }
                });
            } catch (Throwable $exception) {
                $this->logDeliveryFailure($type, $exception);
            }
        });
    }

    private function notificationId(string $type, int|string $event, int $recipient): string
    {
        $hex = hash('sha256', "{$type}:{$event}:{$recipient}");
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }

    private function logDeliveryFailure(string $type, Throwable $exception, ?int $recipient = null): void
    {
        try {
            logger()->warning('Workflow notification delivery failed.', [
                'notification_type' => $type,
                'recipient_id' => $recipient,
                'exception' => $exception::class,
            ]);
        } catch (Throwable) {
            // A failure in diagnostic logging must not interrupt the committed workflow.
        }
    }
}
