<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['amount_minor', 'method', 'reference', 'user_id', 'submission_id'])]
class Payment extends Model
{
    public const METHODS = ['Cash', 'Bank transfer', 'Mobile payment', 'Card'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
