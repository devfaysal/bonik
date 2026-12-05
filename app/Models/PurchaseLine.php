<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'description', 'stock_movement_id', 'quantity', 'unit_cost_minor', 'supplier_warranty_until'])]
class PurchaseLine extends Model
{
    public $timestamps = false;

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class, 'received_movement_id', 'stock_movement_id');
    }
}
