<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property array<int, array{product_id: int, quantity: int}> $lines
 */
#[Fillable(['name', 'lines'])]
class Kit extends Model
{
    use LogsActivity;

    protected function casts(): array
    {
        return ['lines' => 'array'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('quotes')
            ->logOnly(['name', 'lines'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
