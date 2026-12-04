<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceFile extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'round_id',
        'path',
        'thumb_path',
        'original_name',
        'original_size',
        'stored_size',
        'mime',
        'width',
        'height',
        'sha256',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'original_size' => 'integer',
            'stored_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(ExplanationRound::class, 'round_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function storedSizeKb(): string
    {
        return number_format($this->stored_size / 1024, 1) . ' KB';
    }
}
