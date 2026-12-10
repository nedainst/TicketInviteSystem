<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Registration extends Model
{
    protected $fillable = [
        'event_id',
        'name',
        'email',
        'phone',
        'organization',
        'address',
        'status',
        'registered_at',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'notes',
        'qr_code',
        'invitation_sent',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'approved_at' => 'datetime',
            'invitation_sent' => 'boolean',
        ];
    }

    public static function generateUniqueQrCode(): string
    {
        do {
            $code = 'REG-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
        } while (static::where('qr_code', $code)->exists());

        return $code;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }
}
