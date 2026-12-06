<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['supplier_id', 'reference', 'currency', 'submission_id', 'user_id'])]
class Purchase extends Model
{
    use LogsActivity;

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<PurchaseLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseLine::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('purchases')
            ->logOnly(['supplier_id', 'reference', 'bill_number', 'billed_at', 'billed_by', 'currency', 'total_minor', 'paid_minor'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
