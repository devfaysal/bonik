<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property ?int $customer_id
 * @property array{address?: ?string, email?: ?string, phone?: ?string, timezone?: string}|null $seller_details
 * @property-read ?int $payments_sum_amount_minor
 */
#[Fillable(['submission_id', 'customer', 'customer_phone', 'customer_id', 'seller', 'seller_details', 'seller_logo_id', 'currency', 'user_id'])]
class Invoice extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return ['seller_details' => 'array'];
    }

    /** @return HasMany<InvoiceLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<SaleReturn, $this> */
    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function sellerTimezone(): string
    {
        return $this->seller_details['timezone'] ?? 'Asia/Dhaka';
    }

    public function number(): string
    {
        return sprintf('INV-%05d', $this->id);
    }

    public function balanceMinor(): int
    {
        return $this->total_minor - $this->credited_minor - $this->paidMinor() + $this->refunded_minor;
    }

    public function paidMinor(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments->sum('amount_minor');
        }

        if (! array_key_exists('payments_sum_amount_minor', $this->getAttributes())) {
            $this->loadSum('payments', 'amount_minor');
        }

        return (int) $this->payments_sum_amount_minor;
    }

    public function status(): string
    {
        if ($this->credited_minor > 0 && $this->credited_minor === $this->total_minor) {
            return 'Credited';
        }
        if ($this->balanceMinor() === 0) {
            return 'Paid';
        }

        return $this->paidMinor() > 0 ? 'Part paid' : 'Unpaid';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('sales')
            ->logOnly(['customer', 'customer_phone', 'customer_id', 'currency', 'total_minor', 'credited_minor', 'refunded_minor'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
