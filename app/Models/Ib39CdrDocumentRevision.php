<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Ib39CdrDocumentRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'version_number', 'source', 'state', 'storage_disk', 'storage_path', 'original_filename',
        'mime_type', 'size_bytes', 'sha256', 'saved_by', 'final_document_id', 'photo_version_id', 'callback_fingerprint',
    ];

    protected $hidden = ['storage_disk', 'storage_path', 'sha256', 'callback_fingerprint'];

    protected function casts(): array
    {
        return ['version_number' => 'integer', 'size_bytes' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('CDR document revisions are immutable.'));
        static::deleting(fn () => throw new LogicException('CDR document revisions are immutable.'));
    }

    public function saver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saved_by');
    }

    public function finalDocument(): BelongsTo
    {
        return $this->belongsTo(Ib39CdrFinalDocument::class, 'final_document_id');
    }
}
