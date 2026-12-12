<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Registrant extends Model
{
    protected $fillable = ['event_id', 'full_name', 'phone', 'email', 'region', 'residential_location', 'ip_address'];

    protected function casts(): array
    {
        return [
            'email_sent_at' => 'datetime',
            'sms_sent_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Registrant $r) {
            if (! $r->reference) {
                do {
                    // No 0/O/1/I so the code is easy to read out over the phone.
                    $code = 'REG-' . substr(str_shuffle(str_repeat('23456789ABCDEFGHJKLMNPQRSTUVWXYZ', 3)), 0, 6);
                } while (static::where('reference', $code)->exists());
                $r->reference = $code;
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $q : $q->where(fn ($w) => $w
            ->where('full_name', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('phone', 'like', '%' . (preg_replace('/\D/', '', $term) ?: $term) . '%')
            ->orWhere('reference', 'like', "%{$term}%")
            ->orWhere('residential_location', 'like', "%{$term}%"));
    }

    public function firstName(): string
    {
        return Str::before(trim($this->full_name), ' ') ?: $this->full_name;
    }
}
