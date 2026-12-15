<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => __('Current password is incorrect.')]);
        }
        $user->password_hash = Hash::make($data['password']);
        $user->save();
        return back()->with('success', __('Password updated.'));
    }
}
