<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/** Append-only ledger row. A balance is always the sum of a member's rows. */
class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    public const KINDS = ['award' => 'Kontribusi', 'correction' => 'Koreksi', 'adjustment' => 'Penyesuaian'];

    protected $fillable = ['user_id', 'point_rule_id', 'corrects_id', 'kind', 'amount', 'activity', 'source_type',
        'source_id', 'source_label', 'division', 'verified_by', 'reason'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Transaksi poin tidak dapat diubah. Catat koreksi sebagai transaksi baru.'));
        static::deleting(fn () => throw new LogicException('Transaksi poin tidak dapat dihapus. Catat koreksi sebagai transaksi baru.'));
    }

    protected function casts(): array
    {
        return ['amount' => 'integer', 'created_at' => 'datetime'];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(PointCorrectionRequest::class)->latest('id');
    }

    /** Rows a summary reader may see: everything for admins, the recorded division for coordinators. */
    public function scopeReportableTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->can('manage-points') => $query,
            $user->can('verify-points') => $query->forDivision($user->division),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function scopeForDivision(Builder $query, ?string $division): Builder
    {
        return $query->whereRaw('LOWER(TRIM(point_transactions.division)) = ?', [User::divisionKey($division)]);
    }
}
