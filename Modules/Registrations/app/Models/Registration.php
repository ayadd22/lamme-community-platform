<?php

namespace Modules\Registrations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;

class Registration extends Model
{
    protected $fillable = [
        'event_id',
        'user_id',
        'status',
        'check_in_code',
        'checked_in_at',
        'waitlist_position',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'checked_in_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
