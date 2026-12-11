<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const PENDING = 'PENDING';

    public const PAID = 'PAID';

    public const EXPIRED = 'EXPIRED';

    public const CANCELLED = 'CANCELLED';

    public const REVIEW = 'REVIEW';

    public const REFUNDED = 'REFUNDED';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'emailed_at' => 'immutable_datetime', 'ticket_price' => 'integer', 'service_fee' => 'integer', 'total_amount' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function pricePhase(): BelongsTo
    {
        return $this->belongsTo(PricePhase::class);
    }

    public function participant(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [self::PAID, self::EXPIRED, self::CANCELLED, self::REVIEW, self::REFUNDED], true);
    }
}
