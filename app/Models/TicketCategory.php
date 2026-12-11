<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketCategory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quota' => 'integer', 'reserved_count' => 'integer', 'sold_count' => 'integer', 'last_bib_seq' => 'integer'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function phases(): HasMany
    {
        return $this->hasMany(PricePhase::class, 'category_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'category_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'category_id');
    }

    public function slotsRemaining(): int
    {
        return max(0, $this->quota - $this->reserved_count - $this->sold_count);
    }
}
