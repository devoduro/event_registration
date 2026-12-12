<!doctype html>
<html><body style="margin:0;background:#f1f5f9;font-family:Segoe UI,Roboto,Arial,sans-serif;color:#1e293b">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#1c3041;color:#fff;padding:28px 32px">
        <div style="font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#7cc4ea">Registration confirmed</div>
        <div style="font-size:24px;font-weight:bold;margin-top:6px">{{ $event->name }}</div>
    </td></tr>
    @if($event->flyer_in_email && $event->flyerFile())
    <tr><td style="padding:0"><img src="{{ $message->embed($event->flyerFile()) }}" alt="{{ $event->name }} flyer" width="560" style="display:block;width:100%;max-width:560px;height:auto;border:0"></td></tr>
    @endif
    <tr><td style="padding:28px 32px;font-size:15px;line-height:1.6">
        <p style="margin:0 0 12px">Hi {{ $registrant->firstName() }},</p>
        <p style="margin:0 0 16px">Thank you for registering. Your place is confirmed.</p>
        @if($event->email_message)<p style="margin:0 0 16px;white-space:pre-line">{{ $event->email_message }}</p>@endif
        <p style="margin:0 0 6px;font-size:13px;color:#64748b">Your registration code</p>
        <div style="display:inline-block;border:2px dashed #1c3041;border-radius:10px;padding:10px 20px;font-family:monospace;font-size:22px;font-weight:bold;letter-spacing:4px;color:#1c3041">{{ $registrant->reference }}</div>
        <table cellpadding="0" cellspacing="0" style="margin-top:22px;font-size:14px;width:100%">
            @if($event->whenText())<tr><td style="padding:4px 0;color:#64748b;width:140px">Date</td><td>{{ $event->whenText() }}</td></tr>@endif
            @if($event->venue)<tr><td style="padding:4px 0;color:#64748b">Venue</td><td>{{ $event->venue }}</td></tr>@endif
            <tr><td style="padding:4px 0;color:#64748b">Name</td><td>{{ $registrant->full_name }}</td></tr>
            <tr><td style="padding:4px 0;color:#64748b">Phone</td><td>{{ $registrant->phone }}</td></tr>
            <tr><td style="padding:4px 0;color:#64748b">Region</td><td>{{ $registrant->region }}</td></tr>
            <tr><td style="padding:4px 0;color:#64748b">Location</td><td>{{ $registrant->residential_location }}</td></tr>
        </table>
        <p style="margin:22px 0 0;font-size:13px;color:#64748b">Please keep this email. You may be asked for your code at the event.@if(\App\Models\Setting::get('support_phone')) Questions? Call {{ \App\Models\Setting::get('support_phone') }}.@endif</p>
        <p style="margin:12px 0 0;font-size:13px;color:#64748b">{{ \App\Models\Setting::get('organisation_name') }}</p>
    </td></tr>
</table>
</td></tr></table>
</body></html>
