<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_id', 'action', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'reason'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    public static function record(User $actor, string $action, Model $subject, ?array $old = null, ?array $new = null, ?string $reason = null): self
    {
        return self::create(['actor_id' => $actor->id, 'action' => $action, 'auditable_type' => $subject->getTable(),
            'auditable_id' => $subject->getKey(), 'old_values' => $old, 'new_values' => $new, 'reason' => $reason]);
    }
}
