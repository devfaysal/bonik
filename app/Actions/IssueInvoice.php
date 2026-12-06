<?php

namespace App\Actions;

use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use App\Support\CustomerPhone;
use App\Support\InventoryCost;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Facades\Activity;

class IssueInvoice
{
    /** @param array<array-key, array{product_id: int|string, quantity: int|string, serial_numbers?: ?string}> $lines */
    public function handle(User $operator, string $customer, array $lines, string $submissionId, string $draftCurrency, ?string $phone = null, array $quotedPrices = [], ?int $customerId = null, bool $saveCustomer = false): Invoice
    {
        return Activity::defaultCauser($operator, fn (): Invoice => DB::transaction(function () use ($operator, $customer, $lines, $submissionId, $draftCurrency, $phone, $quotedPrices, $customerId, $saveCustomer) {
            $business = BusinessSetting::sharedLock()->findOrFail(BusinessSetting::WORKSPACE_ID);
            $products = Product::whereKey(array_column($lines, 'product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $invoice = Invoice::firstOrCreate(['submission_id' => $submissionId], [
                'user_id' => $operator->id,
                'customer' => $customer,
                'customer_id' => $customerId,
                'customer_phone' => CustomerPhone::digits($phone),
                'seller' => $business->name,
                'seller_details' => $business->only(['address', 'email', 'phone', 'timezone']),
                'seller_logo_id' => $business->logo_id,
                'currency' => $business->currency,
            ]);

            if (! $invoice->wasRecentlyCreated) {
                return $invoice;
            }

            if ($business->currency !== $draftCurrency) {
                throw ValidationException::withMessages(['lines' => __('The business currency changed. Reload this invoice and review its prices before issuing it.')]);
            }

            $total = 0;
            foreach ($lines as $key => $item) {
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];

                if (! $product || (! $product->is_service && $quantity > $product->stock)) {
                    throw ValidationException::withMessages([
                        "lines.$key.quantity" => __('There is insufficient stock for this item.'),
                    ]);
                }

                $line = $invoice->lines()->create([
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'sku' => $product->sku,
                    'unit_price_minor' => $quotedPrices[$product->id] ?? $product->price_minor,
                    'unit_cost_minor' => $product->unit_cost_minor,
                    'quantity' => $quantity,
                ]);
                $total += $line->amountMinor();
                if ($product->is_service) {
                    continue;
                }
                $movement = $product->movements()->create([
                    'invoice_id' => $invoice->id,
                    'quantity' => -$quantity,
                    'reason' => 'Sale',
                    'user_id' => $operator->id,
                ]);
                if ($product->tracks_serials) {
                    $expiry = $product->warranty_months ? now($business->timezone)->addMonthsNoOverflow($product->warranty_months)->toDateString() : null;
                    $line->cost_total_minor = SerialStock::issue($product, $item['serial_numbers'] ?? null, $movement, $line, "lines.$key.serial_numbers", $business->currency, $expiry);
                    $product->stock -= $quantity;
                } else {
                    $line->cost_total_minor = InventoryCost::remove($product, $quantity);
                }

                $line->unit_cost_minor = $line->cost_total_minor !== null && $line->cost_total_minor % $quantity === 0
                    ? intdiv($line->cost_total_minor, $quantity) : null;
                $line->save();
                $product->save();
            }

            if ($saveCustomer && $customerId === null) {
                $invoice->customer_id = Customer::registerContact($customer, $phone)->id;
            }
            $invoice->total_minor = $total;
            $invoice->save();

            return $invoice;
        }, attempts: 3));
    }
}
