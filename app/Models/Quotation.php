<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property ?int $customer_id
 * @property array<int, array{product_id: int, quantity: int, name?: string, sku?: string, price?: int}> $lines
 */
#[Fillable(['submission_id', 'user_id', 'customer', 'customer_phone', 'customer_id', 'site', 'valid_until', 'currency', 'lines', 'total_minor', 'seller_details'])]
class Quotation extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return ['lines' => 'array', 'seller_details' => 'array'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('quotes')
            ->logOnly(['customer', 'customer_phone', 'customer_id', 'site', 'valid_until', 'currency', 'total_minor', 'accepted_at', 'accepted_by', 'invoice_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
