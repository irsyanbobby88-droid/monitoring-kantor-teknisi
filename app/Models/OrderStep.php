<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu catatan perpindahan tahap order beserta pelaku dan waktunya. */
#[Fillable(['order_id', 'step', 'oleh_user_id', 'catatan', 'terjadi_at'])]
class OrderStep extends Model
{
    protected function casts(): array
    {
        return [
            'terjadi_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }
}
