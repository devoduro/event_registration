<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SmsLog;
use App\Services\SmsService;
use App\Support\Phone;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index()
    {
        return view('admin.sms', [
            'logs' => SmsLog::with('registrant')->latest()->paginate(30),
            'stats' => [
                'total' => SmsLog::count(),
                'sent' => SmsLog::where('success', true)->count(),
                'failed' => SmsLog::where('success', false)->count(),
            ],
            'config' => [
                'has_key' => (string) config('services.speso_sms.api_key') !== '',
                'sender' => Setting::get('sms_sender_id', config('services.speso_sms.sender_id')),
                'mailer' => config('mail.default'),
                'from' => config('mail.from.address'),
            ],
        ]);
    }

    public function test(Request $request, SmsService $sms)
    {
        $request->merge(['phone' => Phone::clean($request->input('phone'))]);
        $data = $request->validate(['phone' => ['required', 'regex:/^0[235]\d{8}$/'], 'message' => 'nullable|string|max:300']);
        $result = $sms->send($data['phone'], $data['message'] ?: 'Test message from ' . Setting::get('organisation_name') . '.', null, 'test');

        return back()->with($result['success'] ? 'success' : 'error', 'Test SMS: ' . $result['message']);
    }
}
