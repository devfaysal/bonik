<?php

namespace App\Support;

use App\Models\Product;

/** Values fungible stock. Stock mutations run with the product row locked. */
class InventoryCost
{
    public static function total(Product $product): ?int
    {
        if ($product->stock === 0) {
            return 0;
        }

        if ($product->inventory_cost_tracked) {
            return $product->inventory_cost_minor;
        }

        return $product->unit_cost_minor === null ? null : $product->unit_cost_minor * $product->stock;
    }

    /** Round the proportional cost in minor units without multiplying the full stock value. */
    public static function share(int $total, int $units, int $quantity): int
    {
        $whole = intdiv($total, $units) * $quantity;
        $remainder = ($total % $units) * $quantity;

        return $whole + intdiv($remainder + intdiv($units, 2), $units);
    }

    public static function add(Product $product, int $quantity, ?int $cost): void
    {
        $onHandCost = self::total($product);
        $product->inventory_cost_minor = $onHandCost === null || $cost === null ? null : $onHandCost + $cost;
        $product->inventory_cost_tracked = true;
        $product->stock += $quantity;
    }

    public static function remove(Product $product, int $quantity): ?int
    {
        $total = self::total($product);
        $cost = $total === null ? null : self::share($total, $product->stock, $quantity);
        if ($product->inventory_cost_tracked) {
            $product->inventory_cost_minor = $total === null ? null : $total - $cost;
        }
        $product->stock -= $quantity;

        return $cost;
    }
}
