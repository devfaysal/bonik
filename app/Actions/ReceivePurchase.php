<?php

namespace App\Actions;

use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Support\InventoryCost;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Facades\Activity;

class ReceivePurchase
{
    public function handle(User $operator, array $data): Purchase
    {
        return Activity::defaultCauser($operator, fn (): Purchase => DB::transaction(function () use ($data, $operator) {
            $business = BusinessSetting::sharedLock()->findOrFail(BusinessSetting::WORKSPACE_ID);
            Supplier::upsert([['name' => $data['supplier']]], ['name'], ['name']);
            $supplier = Supplier::where('name', $data['supplier'])->lockForUpdate()->firstOrFail();
            if ($existing = Purchase::where('submission_id', $data['submission_id'])->first()) {
                return $existing;
            }
            if ($data['currency'] !== $business->currency) {
                throw ValidationException::withMessages(['currency' => __('Currency changed. Reopen the receipt to review its costs.')]);
            }
            if (Purchase::where('supplier_id', $supplier->id)->where('reference', $data['reference'])->exists()) {
                throw ValidationException::withMessages(['reference' => __('This supplier receipt is already posted.')]);
            }
            $products = Product::whereKey(array_column($data['lines'], 'product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $purchase = Purchase::create([
                'supplier_id' => $supplier->id,
                'user_id' => $operator->id,
                'reference' => $data['reference'],
                'submission_id' => $data['submission_id'],
                'currency' => $business->currency,
            ]);
            $total = 0;
            foreach ($data['lines'] as $key => $item) {
                $product = $products->get($item['product_id']);
                if (! $product || $product->is_service) {
                    throw ValidationException::withMessages(["lines.$key.product_id" => __('Select a stock item.')]);
                }
                $quantity = (int) $item['quantity'];
                $cost = Money::minor($item['cost']);
                $movement = $product->movements()->create([
                    'quantity' => $quantity,
                    'reason' => 'Purchase receipt #'.$purchase->id,
                    'user_id' => $operator->id,
                ]);
                $purchase->lines()->create([
                    'product_id' => $product->id,
                    'stock_movement_id' => $movement->id,
                    'description' => $product->name,
                    'quantity' => $quantity,
                    'unit_cost_minor' => $cost,
                    'supplier_warranty_until' => $item['supplier_warranty_until'] ?? null,
                ]);
                if ($product->tracks_serials) {
                    SerialStock::receive($product, $item['serial_numbers'] ?? null, $quantity, $movement, "lines.$key.serial_numbers");
                    if ($product->stock === 0) {
                        $product->unit_cost_minor = $cost;
                    }
                    $product->stock += $quantity;
                } else {
                    InventoryCost::add($product, $quantity, $quantity * $cost);
                    $product->unit_cost_minor = $cost;
                }
                $product->save();
                $total += $quantity * $cost;
            }
            $purchase->total_minor = $total;
            $purchase->save();

            return $purchase;
        }, attempts: 3));
    }
}
