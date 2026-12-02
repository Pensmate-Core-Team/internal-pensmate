<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttedeanceCode extends Model
{
    protected $table = 'attedeance_code';
    protected $fillable = ['code', 'is_active', 'expires_at', 'created_by'];
    protected $casts = ['expires_at' => 'datetime',
                        'is_active' => 'boolean'];
}
