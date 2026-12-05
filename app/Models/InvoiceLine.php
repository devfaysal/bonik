<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'description', 'sku', 'unit_price_minor', 'unit_cost_minor', 'quantity'])]
class InvoiceLine extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<SerialSale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(SerialSale::class);
    }

    /** @return BelongsToMany<ProductSerial, $this> */
    public function serials(): BelongsToMany
    {
        return $this->belongsToMany(ProductSerial::class, 'serial_sales')->withPivot('warranty_until', 'returned_at');
    }

    public function amountMinor(): int
    {
        return $this->unit_price_minor * $this->quantity;
    }
}
