<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.account', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.different' => 'Choose a new password that is different from the current one.',
        ]);

        $user = $request->user();
        $user->update(['password' => $request->input('password')]);

        // Sign out every other browser that was using the old password; keep this one signed in.
        Auth::logoutOtherDevices($request->input('password'));
        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }
}
