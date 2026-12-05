<?php

namespace App\Actions;

use App\Models\InvoiceLine;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\SerialSale;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

/** Called inside the stock transaction while the product row is locked. */
class SerialStock
{
    /** @return list<string> */
    private static function numbers(?string $input, int $quantity, string $field): array
    {
        $numbers = preg_split('/\r\n|\r|\n/', $input ?? '');
        $numbers = array_values(array_filter(array_map('trim', $numbers), fn (string $value) => $value !== ''));

        if (count($numbers) !== $quantity) {
            throw ValidationException::withMessages([$field => __('Enter one serial number for each of the :count units.', ['count' => $quantity])]);
        }
        if (count(array_unique($numbers, SORT_STRING)) !== count($numbers)) {
            throw ValidationException::withMessages([$field => __('A serial number appears more than once.')]);
        }
        foreach ($numbers as $number) {
            if (! preg_match('/^[\x20-\x7E]{1,100}$/D', $number)) {
                throw ValidationException::withMessages([$field => __('Each serial number must be 1–100 printable ASCII characters.')]);
            }
        }

        return $numbers;
    }

    public static function receive(Product $product, ?string $input, int $quantity, ?StockMovement $movement, string $field, ?string $costCurrency = null, ?int $totalCost = null, bool $inInspection = false): void
    {
        $now = now();
        $units = self::numbers($input, $quantity, $field);
        $remainder = $totalCost === null ? 0 : $totalCost % $quantity;
        $costPerUnit = $totalCost === null ? null : intdiv($totalCost, $quantity);
        foreach (array_chunk($units, 100, preserve_keys: true) as $numbers) {
            $existing = $product->serials()->whereIn('number', $numbers)->lockForUpdate()->value('number');
            if ($existing !== null) {
                throw ValidationException::withMessages([$field => __('Serial :serial is already registered for this product.', ['serial' => $existing])]);
            }
            ProductSerial::insert(array_map(fn (string $number, int $index) => [
                'product_id' => $product->id,
                'number' => $number,
                'received_movement_id' => $movement?->id,
                'opening_cost_minor' => $costPerUnit === null ? null : $costPerUnit + (int) ($index < $remainder),
                'opening_cost_currency' => $costCurrency,
                'in_inspection' => $inInspection,
                'created_at' => $now,
                'updated_at' => $now,
            ], $numbers, array_keys($numbers)));
        }
    }

    public static function issue(Product $product, ?string $input, StockMovement $movement, ?InvoiceLine $line, string $field, ?string $currency = null, ?string $warrantyUntil = null): ?int
    {
        $total = 0;
        foreach (array_chunk(self::numbers($input, -$movement->quantity, $field), 100) as $numbers) {
            $available = $product->serials()->whereNull('outgoing_movement_id')->where('in_inspection', false)->whereIn('number', $numbers);
            $units = (clone $available)
                ->leftJoin('purchase_lines', 'purchase_lines.stock_movement_id', '=', 'product_serials.received_movement_id')
                ->leftJoin('purchases', 'purchases.id', '=', 'purchase_lines.purchase_id')
                ->select('product_serials.id', 'product_serials.number', 'product_serials.opening_cost_minor', 'product_serials.opening_cost_currency', 'purchase_lines.unit_cost_minor as receipt_cost', 'purchases.currency as receipt_currency')
                ->lockForUpdate()->get();
            $matched = $units->pluck('number')->all();
            $missing = array_diff($numbers, $matched);
            if ($missing !== []) {
                throw ValidationException::withMessages([$field => __('Serial :serial is not in stock for this product.', ['serial' => reset($missing)])]);
            }
            if ($line) {
                $sales = [];
                foreach ($units as $unit) {
                    $costCurrency = $unit->receipt_currency ?? $unit->opening_cost_currency;
                    if ($costCurrency !== null && $costCurrency !== $currency) {
                        throw ValidationException::withMessages([$field => __('This unit was received in a different currency.')]);
                    }
                    $cost = $unit->opening_cost_currency !== null
                        ? $unit->opening_cost_minor
                        : ($unit->receipt_cost ?? $product->unit_cost_minor);
                    $total = $cost === null || $total === null ? null : $total + $cost;
                    $sales[] = ['product_serial_id' => $unit->id, 'invoice_line_id' => $line->id, 'cost_minor' => $cost, 'warranty_until' => $warrantyUntil, 'created_at' => now()];
                }
                SerialSale::insert($sales);
            }
            $available->update(['outgoing_movement_id' => $movement->id, 'invoice_line_id' => $line?->id]);
        }

        return $total;
    }
}
