<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Hash;

class CustumerController extends Controller
{
    public function redirect(){
        return Socialite::driver('google')->redirect();
    }
    public function callback(){
        try{
            $socialUser = Socialite::driver('google')->user();
            $registredUser = User::where('email', $socialUser->email)->first();

            if (!$registredUser){
                $user = User::create([
                    'nama' => $socialUser->name,
                    'email' => $socialUser->email,
                    'role' => '2',
                    'status' => 1,
                    'password' => Hash::make('default_password'),
                ]);
                
                Customer::create([
                    'user_id' => $user->id,
                    'google_id' => $socialUser->id,
                    'google_token' => $socialUser->token
                ]);

                Auth::login($user);
            }else{
                Auth::login($registredUser);
            }
            return redirect()->intended('beranda');
        
        }catch (\Exception $e){
            return redirect("/")->with('error','Terjadi kesalahan saat login dengan Google');
        }
}

public function logout(Request $request){
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/')->with('success','Anda telah berhasil logout.');
    }
}