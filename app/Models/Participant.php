<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'identity_number' => 'encrypted',
            'emergency_name' => 'encrypted',
            'emergency_phone' => 'encrypted',
            'birth_date' => 'date',
            'terms_consented_at' => 'immutable_datetime',
            'privacy_consented_at' => 'immutable_datetime',
            'guardian_consent' => 'boolean',
            'anonymized_at' => 'immutable_datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
