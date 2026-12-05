<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['serial_sale_id', 'submission_id', 'user_id', 'issue', 'status'])]
class WarrantyClaim extends Model
{
    public const STATUSES = ['At shop', 'With supplier', 'Ready for collection', 'Closed'];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(SerialSale::class, 'serial_sale_id');
    }
}
