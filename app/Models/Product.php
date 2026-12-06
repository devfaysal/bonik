<?php

namespace App\Models;

use App\Support\InventoryCost;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property ?string $supplier_barcode
 */
#[Fillable(['sku', 'name', 'price_minor', 'unit_cost_minor', 'reorder_level', 'supplier_barcode', 'tracks_serials', 'is_service', 'warranty_months'])]
class Product extends Model
{
    use HasFactory, LogsActivity;

    protected function casts(): array
    {
        return ['tracks_serials' => 'boolean', 'stock' => 'integer', 'inventory_cost_tracked' => 'boolean', 'inventory_cost_minor' => 'integer'];
    }

    public function usesAverageCost(): bool
    {
        return ! $this->is_service && ! $this->tracks_serials && $this->inventory_cost_tracked && $this->stock > 0;
    }

    public function displayedUnitCost(): ?int
    {
        if (! $this->usesAverageCost()) {
            return $this->unit_cost_minor;
        }

        $total = InventoryCost::total($this);

        return $total === null ? null : (int) round($total / $this->stock);
    }

    /** @return HasMany<ProductSerial, $this> */
    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function labelBarcode(): string
    {
        return sprintf('BNK-%08d', $this->id);
    }

    #[Scope]
    protected function matchingBarcode(Builder $query, string $value): void
    {
        if (preg_match('/^BNK-([0-9]{8,19})$/D', $value, $match)) {
            $id = (int) $match[1];
            if (sprintf('BNK-%08d', $id) === $value) {
                $query->whereKey($id);

                return;
            }
        }

        $query->where('supplier_barcode', $value);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('inventory')
            ->logOnly(['sku', 'name', 'supplier_barcode', 'price_minor', 'unit_cost_minor', 'stock', 'reorder_level', 'tracks_serials', 'is_service', 'warranty_months'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
