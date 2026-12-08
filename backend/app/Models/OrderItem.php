<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'kind', 'package_id', 'addon_id', 'target_order_id', 'name', 'price', 'qty', 'unit'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function targetOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'target_order_id');
    }

    public function addon(): BelongsTo
    {
        return $this->belongsTo(Addon::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function lineTotal(): int
    {
        return $this->price * max(1, $this->qty);
    }
}
