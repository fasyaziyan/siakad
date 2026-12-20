<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function postLogin(Request $request){
    $creds = ['email' => $request->email, 'password' => $request->password];
    $siswaNonaktif = false;

           if(Auth::guard('user')->attempt($creds)){
        return redirect('/dashboard');  
    }
    // Siswa yang sudah lulus atau keluar tidak bisa login lagi.
    if (Auth::guard('siswa')->validate($creds)) {
        $siswa = Auth::guard('siswa')->getLastAttempted();
        if ($siswa->isAktif()) {
            Auth::guard('siswa')->login($siswa);
            return redirect('/dashboard2');
        }
        $siswaNonaktif = true;
    }
    if(Auth::guard('guru')->attempt($creds)){
        return redirect('/dashboard');
    }
    if ($siswaNonaktif) {
        return redirect('/')->with('nonaktif', true);
    }
    return redirect('/')->with('error', 'Email or Password is incorrect');
}
public function logout(Request $request){
    MasukPengelolaController::catatSelesai($request);
    if (Auth::guard('user')->check()){
        Auth::guard('user')->logout();
    }
    elseif (Auth::guard('siswa')->check()){
        Auth::guard('siswa')->logout();
    }
    elseif (Auth::guard('guru')->check()){
        Auth::guard('guru')->logout();
    }
    return redirect('/');
}
}