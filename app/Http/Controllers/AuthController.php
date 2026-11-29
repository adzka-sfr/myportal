<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $credentials['username'])->where('is_active', true)->first();
        $input = (string) $credentials['password'];

        $pinMatches = $user && $user->pin !== null && preg_match('/^\d{4}$/', $input)
            && hash_equals(str_pad((string) $user->pin, 4, '0', STR_PAD_LEFT), $input);

        if ($pinMatches) {
            Auth::login($user, $request->boolean('remember'));
        } elseif (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau kata sandi salah, atau akun sedang dinonaktifkan.'])->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Kamu sudah keluar.');
    }
}
