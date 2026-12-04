<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    use HasFactory;

    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_PREVIEWED = 'previewed';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_IMPORTING = 'importing';
    public const STATUS_IMPORTED = 'imported';
    public const STATUS_FAILED = 'failed';

    public const OVERLAP_SKIP = 'skip';
    public const OVERLAP_UPDATE_OK = 'update_ok';
    public const OVERLAP_CANCEL = 'cancel';

    protected $fillable = [
        'period_id',
        'file_name',
        'file_hash',
        'stored_path',
        'sheet_name',
        'header_row',
        'row_count',
        'cell_count',
        'overlap_policy',
        'warnings',
        'errors',
        'preview_meta',
        'status',
        'progress_percent',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'header_row' => 'integer',
            'row_count' => 'integer',
            'cell_count' => 'integer',
            'warnings' => 'array',
            'errors' => 'array',
            'preview_meta' => 'array',
            'progress_percent' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function shiftRecords(): HasMany
    {
        return $this->hasMany(ShiftRecord::class);
    }
}
