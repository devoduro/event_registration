<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['success' => 'boolean'];
    }

    public function registrant(): BelongsTo
    {
        return $this->belongsTo(Registrant::class);
    }

    /** Plain-language fix for the common SMTP errors, or null. */
    public static function hint(?string $error): ?string
    {
        $e = strtolower((string) $error);

        return match (true) {
            $e === '' => null,
            str_contains($e, '535') || str_contains($e, 'username and password not accepted') || str_contains($e, 'authenticat')
                => 'The SMTP login was refused. For Gmail, MAIL_PASSWORD must be a 16-character App Password (Google Account → Security → 2-Step Verification → App passwords), not the normal Gmail password.',
            str_contains($e, 'timed out') || str_contains($e, 'connection refused') || str_contains($e, 'could not be established') || str_contains($e, 'network is unreachable')
                => 'The server could not reach the mail server. Many shared hosts block outgoing SMTP to Gmail: try MAIL_PORT=587 with MAIL_SCHEME=smtp, or use the email account from your hosting cPanel (MAIL_HOST=mail.yourdomain, port 465).',
            str_contains($e, 'certificate') || str_contains($e, 'ssl') || str_contains($e, 'tls')
                => 'A secure-connection error. Check MAIL_HOST matches the mail server name, and use port 465 (SSL) or 587 (TLS).',
            str_contains($e, 'getaddrinfo') || str_contains($e, 'name or service not known') || str_contains($e, 'no such host')
                => 'The mail server name could not be found. Check MAIL_HOST in .env.',
            str_contains($e, 'sender address rejected') || str_contains($e, 'not owned by user') || str_contains($e, '553') || str_contains($e, '550')
                => 'The mail server refused the sender or recipient. MAIL_FROM_ADDRESS should be the same address as MAIL_USERNAME; also check the registrant\'s email address.',
            str_contains($e, 'daily') || str_contains($e, 'limit') || str_contains($e, '421') || str_contains($e, '454')
                => 'The mail server is limiting how many emails you can send. Wait a while, or use a mail service with higher limits.',
            default => null,
        };
    }
}
