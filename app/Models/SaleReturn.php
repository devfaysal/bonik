<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['invoice_id', 'invoice_line_id', 'serial_sale_id', 'legacy_serial_id', 'replacement_serial_id', 'user_id', 'submission_id', 'kind', 'condition', 'quantity', 'reason', 'credit_minor', 'refund_minor', 'refund_method', 'cost_reversal_minor'])]
class SaleReturn extends Model
{
    use LogsActivity;

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<SerialSale, $this> */
    public function original(): BelongsTo
    {
        return $this->belongsTo(SerialSale::class, 'serial_sale_id');
    }

    /** @return BelongsTo<ProductSerial, $this> */
    public function legacySerial(): BelongsTo
    {
        return $this->belongsTo(ProductSerial::class, 'legacy_serial_id');
    }

    public function returnedSerial(): ?ProductSerial
    {
        $original = $this->getRelationValue('original');

        return ($original instanceof SerialSale ? $original->serial : null) ?? $this->legacySerial;
    }

    /** @return BelongsTo<ProductSerial, $this> */
    public function replacement(): BelongsTo
    {
        return $this->belongsTo(ProductSerial::class, 'replacement_serial_id');
    }

    /** @return BelongsTo<InvoiceLine, $this> */
    public function line(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class, 'invoice_line_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('service')
            ->logOnly(['invoice_id', 'invoice_line_id', 'kind', 'condition', 'quantity', 'reason', 'credit_minor', 'refund_minor', 'refund_method', 'released_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
