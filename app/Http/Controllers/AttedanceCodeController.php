<?php

namespace App\Http\Controllers;

use App\Models\attedance_code;
use App\Models\AttedeanceCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class AttedanceCodeController extends Controller
{
    public function store(Request $request){
        $request->validate([
            'expires_in_minutes' => ['nullable','integer', 'min:1', 'max:1440'],
        ]);
    
        AttedeanceCode::where('is_active',true)->update(['is_active'=>false]);

        $expiresAt = $request->filled('expires_in_minutes')
            ?now()->addMinutes((int) $request->expires_in_minutes)
            : null;

        $code = AttedeanceCode::create([
            'code' => strtoupper(Str::random(8)),
            'is_active' => true,
            'expires_at' => $expiresAt,
            'created_by'=> Auth::id(),
        ]);
        return response()->json([
            'message'=> 'Kode Acak Berhasil Dibuat',
            'id'=>$code->id,
            'code' => $code->code,
            'expires_at'=> $code->expires_at?->toDateTimeString(),
        ],201 );
    }
    public function active(){
        $code = AttedeanceCode::where('is_active',true)->latest()->first();
        if (! $code){
            return response()->json([
                'message' => 'Tidak Ada Kode Absensi Yang Aktif',
                'data' => null,
            ],200);
        }
        if ($code->expires_at && now()->greaterThan($code->expires_at)){
            $code->update([
                'is_active' => false
            ]);

            return response()->json([
            'message'=> 'Kode Absensi Sebelumnya Sudah Kadaluarsa',
            'data'=> null
        ],200);
        }
        return response()->json([
            'message' => 'Kode Absen Telah Ditemukan',
            'data' => [
                'id'=> $code->id,
                'code'=>$code->code,
                'is_Active'=>$code->is_active,
                'expires_at'=> $code->expires_at,
            ],
        ],200);
    }
    public function close($id){
        $code = AttedeanceCode::find($id);

        if(!$code){
            return response()->json([
                'message'=> 'Kode Absensi Tidak Ditemukan',
            ],404);
        }
        $code->update([
            'is_active'=> false
        ]);
        return response()->json([
            'messsage'=> 'Absensi Berhasil Ditutup'
        ],200);
    }
    public function Rekap(){
        $rekap = AttedeanceCode::with('attedanceCode')
            ->where('user_id',Auth::id())
            ->latest()
            ->get();

        return response()->json([
            'data'=>$rekap
        ],200);
    }
}
