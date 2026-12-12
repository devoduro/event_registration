<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = [
        'name', 'description', 'venue', 'starts_at', 'ends_at', 'capacity',
        'registration_closes_at', 'is_open', 'sms_template', 'email_message', 'flyer_in_email',
    ];

    protected $attributes = ['is_open' => true];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'is_open' => 'boolean',
            'flyer_in_email' => 'boolean',
            'capacity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $e) {
            $base = Str::slug($e->name) ?: 'event';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
            $e->slug = $slug;
        });
        static::deleted(fn (Event $e) => app(\App\Services\FlyerService::class)->deleteFile($e->flyer_path));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function visits(): HasMany
    {
        return $this->hasMany(PageVisit::class);
    }

    public function registrants(): HasMany
    {
        return $this->hasMany(Registrant::class);
    }

    /** Events taking registrations now (switch on, not closed, not full). Capacity is checked per event. */
    public function scopeAcceptingRegistrations(Builder $q): Builder
    {
        return $q->where('is_open', true)
            ->where(fn ($w) => $w->whereNull('registration_closes_at')->orWhere('registration_closes_at', '>', now()));
    }

    public function spotsLeft(): ?int
    {
        if (! $this->capacity) {
            return null;
        }
        $count = $this->registrants_count ?? $this->registrants()->count();

        return max(0, $this->capacity - $count);
    }

    /** Why registration is closed, or null when it is open. */
    public function closedReason(): ?string
    {
        if (! $this->is_open) {
            return 'Registration for this event is closed.';
        }
        if ($this->registration_closes_at && $this->registration_closes_at->isPast()) {
            return 'Registration closed on ' . $this->registration_closes_at->format('d M Y, g:ia') . '.';
        }
        if ($this->spotsLeft() === 0) {
            return 'This event is fully booked.';
        }

        return null;
    }

    /** "Saturday, 20 March 2027, 9:00am – 4:00pm" */
    public function whenText(): ?string
    {
        if (! $this->starts_at) {
            return null;
        }
        $text = $this->starts_at->format('l, j F Y, g:ia');
        if ($this->ends_at) {
            $text .= ' – ' . ($this->ends_at->isSameDay($this->starts_at) ? $this->ends_at->format('g:ia') : $this->ends_at->format('l, j F Y, g:ia'));
        }

        return $text;
    }

    public function shortWhen(): ?string
    {
        return $this->starts_at?->format('D j M Y, g:ia');
    }

    public function flyerUrl(): ?string
    {
        return $this->flyer_path ? asset('uploads/' . $this->flyer_path) : null;
    }

    public function flyerFile(): ?string
    {
        return $this->flyer_path && is_file($f = public_path('uploads/' . $this->flyer_path)) ? $f : null;
    }

    public function publicUrl(): string
    {
        return route('event.show', $this);
    }
}
