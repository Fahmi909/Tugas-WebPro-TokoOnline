<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Hash;
use App\Helpers\ImageHelper;

class CustumerController extends Controller
{
    public function akun($id){
        $loggedInCustomerId = Auth::user()->id;
        if ($id != $loggedInCustomerId){
            return redirect()->route('customer.akun',['id' => $loggedInCustomerId])
            ->with('msgError','Anda tidak berhak mengakses akun ini.');
        }
        $customer = Customer::where('user_id',$id)->firstOrFail();
        return view('v_customer.edit',[
            'judul' => 'Customer',
            'subjudul' => 'Akun Customer',
            'edit' => $customer,
        ]);
    }
    public function updateAkun(Request $request, $id){
        $customer = Customer::where('user_id',$id)->firstOrFail();
        $rules = [
            'nama' => 'required|max:255',
            'hp' => 'required|min:10|max:13',
            'foto' => 'image|mimes:jpeg,jpg,png,gif|file|max:1024',
        ];
        $messages = [
            'foto.image' => 'Format gambar gunakan file dengan eksistensi jpeg,jpg,png atau gif.',
            'foto.max' => 'Ukuran file gambar Maksimal adalah 1024 KB.'
        ];
        if ($request->email != $customer->user->email){
            $rules['email'] = 'required|max:255|email|unique:customer';
        }
        if ($request->email != $customer->user->email){
            $rules['alamat'] = 'required';
        }
        if ($request->email != $customer->user->email){
            $rules['pos'] = 'required';
        }
        $validatedData = $request->validate($rules, $messages); 
        if ($request->file('foto')){
            if ($customer->user->foto){
                $oldImagePath = public_path('storage/img-customer/') . $customer->user->foto;
                if (file_exists($oldImagePath)){
                    unlink($oldImagePath);
                }
                $file = $request->file('foto');
                $extention = $file->getClientOriginalExtension();
                $originalFileName = date('YmdHis'). '_' . uniqid() . '.' . $extention;
                $directory = 'storage/img-customer/';
                ImageHelper::uploadAndResize($file, $directory, $originalFileName, 385, 400);
                $validatedData['foto'] = $originalFileName;
            }
            $customer->user->update($validatedData);
            $customer->update([
                'alamat' =>$request->input('alamat'),
                'pos' =>$request->input('pos'),
            ]);
            return redirect()->route('customer.akun',$id)->with('success','Data berhasil');
        }
    }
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

    public function index(){
        $customer = Customer::orderBy('user_id', 'desc')->get();
        return view('backend.v_customer.index', [
            'judul' => 'Customer',
            'sub'   => 'Halaman Customer',
            'index' => $customer
        ]);
    }

}