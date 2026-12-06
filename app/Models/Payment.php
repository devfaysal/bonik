<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['amount_minor', 'method', 'reference', 'user_id', 'submission_id'])]
class Payment extends Model
{
    use LogsActivity;

    public const METHODS = ['Cash', 'Bank transfer', 'Mobile payment', 'Card'];

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('payments')
            ->logOnly(['invoice_id', 'amount_minor', 'method', 'reference'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
