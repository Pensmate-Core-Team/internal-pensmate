<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

class anggota extends Authenticatable
{
    protected $table = 'data_anggota_pensmate';
    public $timestamps = false;
    protected $fillable = ['nrp','nama','password','role'];
    protected $hidden =['password'];
}
