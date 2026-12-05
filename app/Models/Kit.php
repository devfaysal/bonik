<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<int, array{product_id: int, quantity: int}> $lines
 */
#[Fillable(['name', 'lines'])]
class Kit extends Model
{
    protected function casts(): array
    {
        return ['lines' => 'array'];
    }
}
