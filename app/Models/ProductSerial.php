<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSerial extends Model
{
    public function receivedMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'received_movement_id');
    }

    public function outgoingMovement(): BelongsTo
    {
        return $this->belongsTo(StockMovement::class, 'outgoing_movement_id');
    }

    public function purchaseLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseLine::class, 'received_movement_id', 'stock_movement_id');
    }

    public function status(): string
    {
        if ($this->in_inspection) {
            return 'In inspection';
        }
        if ($this->invoice_line_id !== null) {
            return 'Sold';
        }

        return $this->outgoing_movement_id === null ? 'In stock' : 'Removed';
    }
}
