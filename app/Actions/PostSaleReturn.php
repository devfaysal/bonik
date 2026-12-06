<?php

namespace App\Actions;

use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Support\InventoryCost;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Facades\Activity;

class PostSaleReturn
{
    public function handle(User $operator, Invoice $invoice, InvoiceLine $line, array $data): void
    {
        Activity::defaultCauser($operator, fn () => DB::transaction(function () use ($operator, $data, $invoice, $line) {
            $business = BusinessSetting::sharedLock()->findOrFail(BusinessSetting::WORKSPACE_ID);
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if (SaleReturn::where('invoice_id', $invoice->id)->where('submission_id', $data['submission_id'])->exists()) {
                return;
            }
            $product = Product::lockForUpdate()->findOrFail($line->product_id);
            $quantity = (int) $data['quantity'];
            $sale = null;
            $unit = null;
            if ($product->is_service) {
                throw ValidationException::withMessages(['kind' => __('Select a physical item to return.')]);
            }
            if ($line->sales()->exists()) {
                $sale = $line->sales()->whereNull('returned_at')->whereHas('serial', fn ($q) => $q->where('number', $data['serial'] ?? ''))->lockForUpdate()->first();
                if (! $sale || $quantity !== 1) {
                    throw ValidationException::withMessages(['serial' => __('Enter one active serial from this invoice.')]);
                }
                if (WarrantyClaim::where('serial_sale_id', $sale->id)->where('status', '!=', 'Closed')->lockForUpdate()->first(['id'])) {
                    throw ValidationException::withMessages(['serial' => __('Complete the open warranty claim before returning the unit.')]);
                }
                $unit = $sale->serial;
            }
            $credited = SaleReturn::where('invoice_line_id', $line->id)->where('kind', 'credit')->sum('quantity');
            if ($quantity > $line->quantity - $credited) {
                throw ValidationException::withMessages(['quantity' => __('Quantity exceeds the remaining units on this invoice.')]);
            }
            $lineCost = $line->cost_total_minor ?? ($line->unit_cost_minor === null ? null : $line->unit_cost_minor * $line->quantity);
            $cost = $sale ? $sale->cost_minor : $this->bulkReturnCost($lineCost, $line->quantity, (int) $credited, $quantity);
            $replacement = null;
            $credit = $quantity * $line->unit_price_minor;
            if ($data['kind'] === 'exchange') {
                if (! $sale || $product->stock < 1) {
                    throw ValidationException::withMessages(['replacement' => __('Select an available serialized replacement of the same model.')]);
                }
                $movement = $product->movements()->create([
                    'user_id' => $operator->id,
                    'invoice_id' => $invoice->id,
                    'quantity' => -1,
                    'reason' => 'Exchange replacement',
                ]);
                $replacementCost = SerialStock::issue($product, $data['replacement'] ?? null, $movement, $line, 'replacement', $invoice->currency, $sale->warranty_until);
                $replacement = $product->serials()->where('number', $data['replacement'])->lockForUpdate()->firstOrFail();
                $product->decrement('stock');
                $cost = $cost === null || $replacementCost === null ? null : $cost - $replacementCost;
                $credit = 0;
            }
            $refund = max(0, $credit - $invoice->balanceMinor());
            if ($refund > 0 && empty($data['refund_method'])) {
                throw ValidationException::withMessages(['refund_method' => __('Select how the refund was paid before posting this credit.')]);
            }
            if ($sale) {
                $sale->returned_at = now();
                $sale->save();
                $unit->invoice_line_id = null;
                $unit->outgoing_movement_id = null;
                $unit->in_inspection = $data['condition'] === 'inspection';
                $unit->save();
            }
            $legacySerial = null;
            if ($product->tracks_serials && ! $sale) {
                $serial = $data['serial'] ?? null;
                if ($quantity !== 1 || blank($serial)) {
                    throw ValidationException::withMessages(['serial' => __('Enter one serial number for the returned unit.')]);
                }

                SerialStock::receive($product, $serial, 1, null, 'serial',
                    costCurrency: $invoice->currency, totalCost: $cost, inInspection: $data['condition'] === 'inspection');
                $legacySerial = $product->serials()->where('number', trim($serial))->firstOrFail();
            }

            $record = SaleReturn::create([
                'invoice_id' => $invoice->id,
                'invoice_line_id' => $line->id,
                'serial_sale_id' => $sale?->id,
                'legacy_serial_id' => $legacySerial?->id,
                'replacement_serial_id' => $replacement?->id,
                'user_id' => $operator->id,
                'submission_id' => $data['submission_id'],
                'kind' => $data['kind'],
                'condition' => $data['condition'],
                'quantity' => $quantity,
                'reason' => $data['reason'],
                'credit_minor' => $credit,
                'refund_minor' => $refund,
                'refund_method' => $refund > 0 ? $data['refund_method'] : null,
                'cost_reversal_minor' => $cost,
            ]);
            if ($data['condition'] === 'resellable') {
                $this->restock($product, $record, $operator->id, $invoice->currency, $business->currency);
            }
            $invoice->credited_minor += $credit;
            $invoice->refunded_minor += $refund;
            $invoice->save();
        }, attempts: 3));
    }

    public function release(User $operator, SaleReturn $return): void
    {
        Activity::defaultCauser($operator, fn () => DB::transaction(function () use ($operator, $return) {
            $business = BusinessSetting::sharedLock()->findOrFail(BusinessSetting::WORKSPACE_ID);
            $return = SaleReturn::lockForUpdate()->findOrFail($return->id);
            if ($return->released_at || $return->condition !== 'inspection') {
                return;
            }
            $product = Product::lockForUpdate()->findOrFail($return->line->product_id);
            if ($serial = $return->returnedSerial()) {
                $serial->in_inspection = false;
                $serial->save();
            }
            $this->restock($product, $return, $operator->id, $return->invoice->currency, $business->currency);
            $return->released_at = now();
            $return->save();
        }, attempts: 3));
    }

    private function bulkReturnCost(?int $total, int $units, int $alreadyReturned, int $quantity): ?int
    {
        if ($total === null) {
            return null;
        }

        return InventoryCost::share($total, $units, $alreadyReturned + $quantity)
            - InventoryCost::share($total, $units, $alreadyReturned);
    }

    private function restock(Product $product, SaleReturn $return, int $operator, string $invoiceCurrency, string $stockCurrency): void
    {
        if ($product->tracks_serials) {
            $product->stock += $return->quantity;
        } else {
            $cost = $invoiceCurrency === $stockCurrency ? $return->cost_reversal_minor : null;
            InventoryCost::add($product, $return->quantity, $cost);
        }
        $product->save();

        $movement = $product->movements()->create([
            'user_id' => $operator,
            'invoice_id' => $return->invoice_id,
            'quantity' => $return->quantity,
            'reason' => 'Return #'.$return->id,
        ]);
        if ($serial = $return->legacySerial) {
            $serial->received_movement_id = $movement->id;
            $serial->save();
        }
    }
}
