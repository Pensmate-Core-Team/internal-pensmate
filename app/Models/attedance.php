<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class attedance extends Model
{
    protected $table = 'attedeance_anggota';
    protected $fillable = ['attedance_code_id', 
    'user_id', 
    'code_used', 
    'attedance_date', 
    'checked_in_at'];

    protected $casts = [
        'attedance_date' => 'date',
        'checked_in_at' => 'datetime'
    ];
    public function user(){
        return $this->belongsTo(anggota::class, 'user_id', 'nrp');
    }
    public function attedanceCode(){
        return $this->belongsTo(AttedeanceCode::class);
    }
}
