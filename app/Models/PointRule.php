<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointRule extends Model
{
    /** Activities that leave a verifiable record in the portal. */
    public const SOURCES = ['content' => 'Konten terunggah (PIC)', 'attendance' => 'Kehadiran pada sesi absensi'];

    protected $fillable = ['name', 'source_type', 'points', 'is_active'];

    protected function casts(): array
    {
        return ['points' => 'integer', 'is_active' => 'boolean'];
    }
}
