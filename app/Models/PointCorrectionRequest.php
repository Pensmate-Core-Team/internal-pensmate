<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointCorrectionRequest extends Model
{
    public const STATUSES = ['submitted' => 'Koreksi diajukan', 'approved' => 'Koreksi disetujui', 'rejected' => 'Koreksi ditolak'];

    protected $fillable = ['point_transaction_id', 'requested_by', 'reason'];

    protected $attributes = ['status' => 'submitted'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PointTransaction::class, 'point_transaction_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }
}
