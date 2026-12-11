<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class DataRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['details' => 'encrypted', 'admin_response' => 'encrypted', 'handled_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (DataRequest $dataRequest): void {
            if ($dataRequest->status === 'resolved' || $dataRequest->status === 'rejected') {
                $dataRequest->handled_by ??= Auth::id();
                $dataRequest->handled_at ??= now();
            } else {
                $dataRequest->handled_by = null;
                $dataRequest->handled_at = null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
