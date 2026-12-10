<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SessionController {
    public function create() { return view('login'); }
    public function store(Request $request) {
        $data=$request->validate(['email'=>'required|email:rfc|max:190','password'=>'required|string|max:200']);
        if (!Auth::attempt($data)) return back()->withErrors(['email'=>'Invalid email or password.'])->onlyInput('email');
        $request->session()->regenerate();
        return redirect()->intended('/');
    }
    public function destroy(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect('/login');
    }
}
