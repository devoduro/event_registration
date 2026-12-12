<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users', ['users' => User::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $request->merge(['phone' => Phone::clean($request->input('phone'))]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'regex:/^0[235]\d{8}$/', Rule::unique('users', 'phone')],
            'password' => ['required', Password::min(8)],
        ]);
        User::create($data + ['role' => 'admin', 'is_active' => true]);

        return back()->with('success', 'Admin account created.');
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 422, 'You cannot deactivate your own account.');
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? "{$user->name} can sign in again." : "{$user->name} can no longer sign in.");
    }
}
