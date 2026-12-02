<?php

namespace App\Http\Controllers;

use App\Models\anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(){
        return view('login.index');
    }

    public function login(Request $request){
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string'
        ]);
        $anggota = anggota::where('nrp', $credentials['login'])
            ->orWhere('nama',$credentials['login'])
            ->first();

            if($anggota && Hash::check($credentials['password'],$anggota->password)){
                Auth::login($anggota,$request->boolean('remember'));
                $request->session()->regenerate();
                if($anggota->role === 'admin'){
                    return redirect()->route('dashboardAdmin');
                }
                return redirect()->route('user.home');
            }
            return back()
                ->withErrors(['login' => 'Nama/NRP/Password Yang Anda Masukan Salah!!.'])
                ->onlyInput('login');
    }
    public function logout(Request $request){
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
