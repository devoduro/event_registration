<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            's' => Setting::allValues(),
            'env' => [
                'sms_key' => (string) config('services.speso_sms.api_key') !== '',
                'sms_sender' => config('services.speso_sms.sender_id'),
                'mailer' => config('mail.default'),
                'mail_from' => config('mail.from.address'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'organisation_name' => 'required|string|max:100',
            'support_phone' => 'nullable|string|max:30',
            'sms_sender_id' => ['nullable', 'string', 'max:11', 'regex:/^[A-Za-z0-9 ]+$/'],
            'sms_template' => 'required|string|max:480',
            'mail_from_name' => 'nullable|string|max:100',
            'reply_to_email' => 'nullable|email|max:150',
        ], ['sms_sender_id.max' => 'SMS sender IDs can be at most 11 characters.', 'sms_sender_id.regex' => 'Use letters, numbers and spaces only in the sender ID.']);

        Setting::put($data + [
            'email_enabled' => $request->boolean('email_enabled') ? '1' : '0',
            'sms_enabled' => $request->boolean('sms_enabled') ? '1' : '0',
        ]);

        return back()->with('success', 'Settings saved.');
    }
}
