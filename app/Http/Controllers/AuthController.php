<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }
    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', strtolower($data['email']))->first();
        if (!$user || !$user->active || !Hash::check($data['password'], $user->password_hash)) {
            return back()->withErrors(['email' => __('Email or password is incorrect.')])->onlyInput('email');
        }
        Auth::login($user);
        $request->session()->regenerate();
        $destination = match ($user->role) {
            'admin' => route('admin.dashboard'),
            'manager' => route('manager.support'),
            'customer_service' => route('support.desk'),
            'cashier' => route('cashier.index'),
            'usher' => route('usher.index'),
            default => route('movies.index'),
        };
        return redirect()->intended($destination);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);
        $user = User::create([
            'full_name' => $data['full_name'],
            'email' => strtolower($data['email']),
            'password_hash' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'role' => 'customer',
            'active' => true,
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('movies.index')->with('success', __('Registration successful.'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
