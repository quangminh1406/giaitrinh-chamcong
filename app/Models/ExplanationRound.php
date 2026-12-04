<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExplanationRound extends Model
{
    use HasFactory;

    public const DECISION_PENDING = 'pending';
    public const DECISION_APPROVED = 'approved';
    public const DECISION_REJECTED = 'rejected';

    protected $fillable = [
        'explanation_id',
        'round_no',
        'requested_code',
        'reason',
        'submitted_by',
        'submitted_at',
        'decision',
        'decision_reason',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'round_no' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function explanation(): BelongsTo
    {
        return $this->belongsTo(Explanation::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function evidenceFiles(): HasMany
    {
        return $this->hasMany(EvidenceFile::class, 'round_id')->orderBy('id');
    }

    public function decisionLabel(): string
    {
        return match ($this->decision) {
            self::DECISION_APPROVED => 'HR đã đồng ý',
            self::DECISION_REJECTED => 'HR đã từ chối',
            default => 'Đang chờ HR xét duyệt',
        };
    }
}
