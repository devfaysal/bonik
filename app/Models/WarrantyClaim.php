<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['serial_sale_id', 'submission_id', 'user_id', 'issue', 'status'])]
class WarrantyClaim extends Model
{
    use LogsActivity;

    public const STATUSES = ['At shop', 'With supplier', 'Ready for collection', 'Closed'];

    /** @return BelongsTo<SerialSale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(SerialSale::class, 'serial_sale_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('service')
            ->logOnly(['serial_sale_id', 'issue', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
