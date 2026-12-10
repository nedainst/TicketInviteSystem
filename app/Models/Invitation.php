<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Invitation extends Model
{
    protected $fillable = [
        'event_id',
        'invitation_code',
        'guest_name',
        'guest_email',
        'guest_phone',
        'guest_organization',
        'ticket_tier',
        'rsvp_status',
        'rsvp_notes',
        'email_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'email_sent_at' => 'datetime',
        ];
    }

    public static function generateUniqueCode(string $prefix = 'INV'): string
    {
        do {
            $code = strtoupper($prefix).'-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
        } while (static::where('invitation_code', $code)->exists());

        return $code;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }
}
