<?php

namespace App\Models;

use App\Enums\Ib39CdrStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ib39CdrProcessing extends Model
{
    protected $fillable = [
        'status',
        'started_at',
        'due_at',
        'completed_at',
        'completed_by',
        'remarks',
        'delay_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => Ib39CdrStatus::class,
            'started_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function surfacedFormerRebel(): BelongsTo
    {
        return $this->belongsTo(Ib39SurfacedFormerRebel::class, 'ib39_surfaced_former_rebel_id');
    }

    public function form(): HasOne
    {
        return $this->hasOne(Ib39CdrForm::class, 'cdr_processing_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(Ib39CdrStatusHistory::class, 'cdr_processing_id');
    }

    public function documentRevisions(): HasMany
    {
        return $this->hasMany(Ib39CdrDocumentRevision::class, 'cdr_processing_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Ib39CdrComment::class, 'cdr_processing_id');
    }

    public function finalDocument(): HasOne
    {
        return $this->hasOne(Ib39CdrFinalDocument::class, 'cdr_processing_id')->latestOfMany('id');
    }

    public function finalDocuments(): HasMany
    {
        return $this->hasMany(Ib39CdrFinalDocument::class, 'cdr_processing_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Ib39CdrPhoto::class, 'cdr_processing_id');
    }
}
