<?php

namespace App\Http\Controllers;

use App\Models\attedance;
use App\Models\AttedeanceCode;
use Illuminate\Http\Request;

class AttedanceScanController extends Controller
{
    public function store(Request $request){
        $validate = $request->validate([
            'code' =>['required','string', 'max:100'],
        ]);
        $inputcode = strtoupper(trim($validate['code']));
        $user = $request->user();
        $activeCode = AttedeanceCode::where('code',$inputcode)
        ->where('is_active',true)
        ->where(function($query){
            $query->whereNull('expires_at')
                 ->orWhere('expires_at', '>', now());
        })
        ->first();

        if (! $activeCode){
            return response()->json([
                'status'=>'Invalid Presensi',
                'message'=> 'Kode Tidak Aktif Dan Salah Atau Sudah Kedaluarsa',
            ], 422);
        }

        $alreadyChekedIn = attedance::where('user_id',$user->id)
        ->where('attedance_code_id', $activeCode->id)
        ->exists();

        if ($alreadyChekedIn){
            return response()->json([
                'status' => 'Duplicate',
                'message'=>'Anda Telah Melakukan Presensi'
            ],409);
        }
        $now = now();

        attedance::create([
            'user_id' =>$user->nrp,
            'attedance_code_id' => $activeCode->id,
            'code_used' => $activeCode->code,
            'attedance_date'=> $now->toDateString(),
            'checked_in_at'=> $now
        ]);
        return response()->json([
            'status' => 'succes',
            'message' => 'Absensi Berhasil Dicatat ',
            'time'=>$now->format('H:i:s')
        ],201);
    }   
}
