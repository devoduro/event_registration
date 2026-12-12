<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Key/value settings edited by admins on the Settings page. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'organisation_name' => 'Event Registration',
        'email_enabled' => '1',
        'sms_enabled' => '1',
        'sms_sender_id' => null,     // empty = SPESO_SMS_SENDER_ID from .env
        'sms_template' => 'Hi {name}, you are registered for {event}{when}. Your code: {code}. Thank you!',
        'mail_from_name' => null,    // empty = organisation name
        'reply_to_email' => null,
        'support_phone' => null,
    ];

    public static function allValues(): array
    {
        return Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all()) + self::DEFAULTS;
    }

    public static function get(string $key, $default = null)
    {
        $v = static::allValues()[$key] ?? null;

        return ($v === null || $v === '') ? ($default ?? self::DEFAULTS[$key] ?? null) : $v;
    }

    public static function enabled(string $key): bool
    {
        return (string) static::get($key) === '1';
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }
}
