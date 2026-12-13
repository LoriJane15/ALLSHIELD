<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FrProgramStatus extends Model
{
    public const NOT_COMPLETED = 'not_completed';

    public const STATUS_LABELS = [
        'Not-Started' => 'Not-Started',
        'On-going' => 'On-going',
        'Completed' => 'Completed',
        self::NOT_COMPLETED => 'Not Completed',
    ];

    protected $fillable = [
        'former_rebel_id', 'reintegration_status', 'reintegration_date', 'non_completion_reason', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['reintegration_date' => 'date'];
    }

    public function formerRebel(): BelongsTo
    {
        return $this->belongsTo(FormerRebel::class);
    }
}
