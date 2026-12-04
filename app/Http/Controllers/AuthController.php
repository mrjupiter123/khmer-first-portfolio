<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,RateLimiter};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class AuthController extends Controller {
    public function login(Request $r) {
        $data=$r->validate(['email'=>'required|email','password'=>'required|string']);
        $key=Str::lower($data['email']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key,5)) throw ValidationException::withMessages(['email'=>__('ui.too_many')]);
        if (!Auth::attempt($data)) { RateLimiter::hit($key,60); throw ValidationException::withMessages(['email'=>__('ui.invalid_login')]); }
        RateLimiter::clear($key); $r->session()->regenerate(); return redirect()->intended('/dashboard');
    }
    public function logout(Request $r) { Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect('/'); }
}
