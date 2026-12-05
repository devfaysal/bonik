<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['invoice_id', 'quantity', 'reason', 'user_id', 'submission_id'])]
class StockMovement extends Model
{
    public function displayReason(): string
    {
        if ($this->submission_id !== null) {
            return $this->reason;
        }

        if (preg_match('/^(Purchase receipt|Return) #(\d+)$/D', $this->reason, $match)) {
            return __($match[1] === 'Return' ? 'Return #:id' : 'Purchase receipt #:id', ['id' => $match[2]]);
        }

        return match ($this->reason) {
            'Sale', 'Exchange replacement' => __($this->reason),
            default => $this->reason,
        };
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
