<?php

namespace App\Models;

use App\Enums\Ib39CdrStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Ib39CdrStatusHistory extends Model
{
    public const ONLYOFFICE_SUMMARY = 'Document content updated through OnlyOffice';

    protected $fillable = [
        'user_id',
        'from_status',
        'to_status',
        'event',
        'remarks',
        'delay_reason',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => Ib39CdrStatus::class,
            'to_status' => Ib39CdrStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('CDR status history entries are immutable.'));
        static::deleting(fn () => throw new LogicException('CDR status history entries are immutable.'));
    }

    public function processing(): BelongsTo
    {
        return $this->belongsTo(Ib39CdrProcessing::class, 'cdr_processing_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function draftRemarks(array $summary, string $source, ?int $version = null, ?string $receipt = null): string
    {
        return json_encode(array_filter([
            'summary' => $summary, 'source' => $source, 'version' => $version, 'receipt' => $receipt,
        ], fn ($value) => $value !== null), JSON_THROW_ON_ERROR);
    }

    public function draftDetails(): array
    {
        if (! in_array($this->event, ['draft_saved', 'draft_updated'], true)) {
            return [];
        }
        if ($this->remarks === 'Edited in Word editor') {
            return ['summary' => [self::ONLYOFFICE_SUMMARY], 'source' => 'onlyoffice'];
        }
        $details = json_decode($this->remarks ?? '', true);

        return is_array($details) && is_array($details['summary'] ?? null) ? $details : [];
    }
}
