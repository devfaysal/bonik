<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\Kit;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\SaleReturn;
use App\Models\SerialSale;
use App\Models\User;
use App\Models\WarrantyClaim;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ShopWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function receipt(Product $product, string $serial, string $cost): array
    {
        return [
            'supplier' => 'Camera Supply',
            'currency' => 'BDT',
            'reference' => 'Delivery '.$serial,
            'submission_id' => (string) Str::uuid(),
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'cost' => $cost,
                'supplier_warranty_until' => '2029-05-01',
                'serial_numbers' => $serial,

            ]],
        ];
    }

    public function test_purchase_billing_payment_and_exact_serial_cost_survive_retries(): void
    {
        $this->get(route('purchases.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $model = Product::factory()->create(['tracks_serials' => true, 'price_minor' => 20000]);
        $first = $this->receipt($model, 'CAM-01', '100.11');
        $this->get(route('purchases.create'))->assertOk()->assertSee('Receipt unit cost');
        $this->post(route('purchases.store'), $first)->assertSessionHasNoErrors();
        $this->post(route('purchases.store'), $first)->assertSessionHasNoErrors();
        $second = $this->receipt($model, 'CAM-02', '120.12');
        $this->post(route('purchases.store'), $second)->assertSessionHasNoErrors();
        $this->post(route('purchases.store'), $this->receipt($model, 'CAM-02', '10'))->assertSessionHasErrors('reference');
        $bad = $this->receipt($model, 'CAM-03', '2.00');
        $bad['lines'][0]['serial_numbers'] = 'CAM-02';
        $this->post(route('purchases.store'), $bad)->assertSessionHasErrors('lines.0.serial_numbers');
        $purchase = Purchase::oldest('id')->firstOrFail();
        $this->get(route('purchases.index'))->assertOk()->assertSee('Camera Supply');
        $this->get(route('purchases.show', $purchase))->assertOk()->assertSee('CAM-01');
        $payment = ['amount' => '60', 'method' => 'Cash', 'submission_id' => (string) Str::uuid()];
        $this->post(route('purchases.pay', $purchase), $payment)->assertSessionHasErrors('amount');
        $this->post(route('purchases.bill', $purchase), ['bill_number' => 'B-1'])->assertSessionHasNoErrors();
        $this->post(route('purchases.bill', Purchase::latest('id')->first()), ['bill_number' => 'B-1'])->assertSessionHasErrors('bill_number');
        $this->post(route('purchases.pay', $purchase), $payment)->assertSessionHasNoErrors();
        $this->post(route('purchases.pay', $purchase), $payment)->assertSessionHasNoErrors();
        $payment['submission_id'] = (string) Str::uuid();
        $this->post(route('purchases.pay', $purchase), $payment)->assertSessionHasErrors('amount');
        $this->assertSame(6000, $purchase->fresh()->paid_minor);
        $this->assertSame(2, $model->fresh()->stock);
        Livewire::test(InvoiceEditor::class)->set('customerPhone', '+880 (1712) 123-456')->set('lines', [['product_id' => $model->id, 'quantity' => 2, 'serial_numbers' => "CAM-01\nCAM-02"]])->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertSame(22023, $invoice->lines()->sole()->cost_total_minor);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSeeInOrder(['Cost of goods sold', 'BDT 220.23', 'Gross profit', 'BDT 179.77']);
        $this->get(route('invoices.index', ['q' => '+880 1712-123456']))->assertSee($invoice->number());
    }

    public function test_exchange_preserves_serial_history_and_warranty_then_refunds_a_paid_sale(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['tracks_serials' => true, 'price_minor' => 15000, 'warranty_months' => 12]);
        $this->post(route('purchases.store'), $this->receipt($product, 'OLD', '75'))->assertSessionHasNoErrors();
        $this->post(route('purchases.store'), $this->receipt($product, 'NEW', '80'))->assertSessionHasNoErrors();
        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 1, 'serial_numbers' => 'OLD']])->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $line = $invoice->lines()->sole();
        $sale = SerialSale::sole();
        $expiry = $sale->warranty_until;
        $returnUrl = route('service.return', [$invoice, $line]);
        $this->get(route('service.form', [$invoice, $line]))->assertOk()->assertSee('Camera Supply')->assertSee($expiry);
        $this->post(route('service.claim', $sale), ['submission_id' => (string) Str::uuid(), 'issue' => 'No video'])->assertSessionHasNoErrors();
        $claim = WarrantyClaim::sole();
        $this->get(route('service.show', $claim))->assertOk()->assertSee('No video');
        $this->get(route('service.index'))->assertOk()->assertSee('OLD');
        $this->post(route('service.claim', $sale), ['submission_id' => (string) Str::uuid(), 'issue' => 'Again'])->assertSessionHasErrors('issue');
        $exchange = [
            'submission_id' => (string) Str::uuid(),
            'kind' => 'exchange',
            'quantity' => 1,
            'condition' => 'inspection',
            'serial' => 'OLD',
            'replacement' => 'NEW',
            'reason' => 'Panel fault',
        ];
        $this->post($returnUrl, $exchange)->assertSessionHasErrors('serial');
        $this->post(route('service.update', $claim), [
            'submission_id' => (string) Str::uuid(),
            'status' => 'Closed',
            'note' => 'Agreed exchange',
            'customer_contacted' => 1,
        ])->assertSessionHasNoErrors();
        $this->post($returnUrl, array_merge($exchange, ['replacement' => 'OLD']))->assertSessionHasErrors('replacement');
        $this->post($returnUrl, $exchange)->assertSessionHasNoErrors();
        $this->post($returnUrl, $exchange)->assertSessionHasNoErrors();
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame($expiry, SerialSale::latest('id')->first()->warranty_until);
        $this->assertSame('In inspection', $product->serials()->where('number', 'OLD')->first()->status());
        $this->assertSame(-500, SaleReturn::sole()->cost_reversal_minor);
        $inspection = SaleReturn::sole();
        $this->post(route('service.release', $inspection))->assertSessionHasNoErrors();
        $this->post(route('service.release', $inspection))->assertSessionHasNoErrors();
        $this->assertSame(1, $product->fresh()->stock);
        $this->post(route('payments.store', $invoice), [
            'amount' => '110',
            'method' => 'Bank transfer',
            'submission_id' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
        $credit = [
            'submission_id' => (string) Str::uuid(),
            'kind' => 'credit',
            'quantity' => 1,
            'condition' => 'resellable',
            'serial' => 'NEW',
            'reason' => 'Returned',
        ];
        $this->post($returnUrl, $credit)->assertSessionHasErrors('refund_method');
        $this->assertSame(1, $product->fresh()->stock);
        $this->post($returnUrl, $credit + ['refund_method' => 'Cash'])->assertSessionHasNoErrors();
        $credit['submission_id'] = (string) Str::uuid();
        $this->post($returnUrl, $credit)->assertSessionHasErrors('serial');
        $this->assertSame(11000, $invoice->fresh()->refunded_minor);
        $this->assertSame(0, $invoice->fresh()->balanceMinor());
        $this->assertSame(2, $product->fresh()->stock);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Credit note')->assertSeeInOrder(['Cost of goods sold', 'BDT 0.00', 'Gross profit', 'BDT 0.00']);
        $this->get(route('dashboard'))->assertOk()->assertSeeInOrder(['Sales this month', 'BDT 0.00', 'Received this month', 'BDT 0.00', 'Outstanding balance', 'BDT 0.00']);
        $this->get(route('invoices.index', ['q' => 'OLD']))->assertSee($invoice->number());
    }

    public function test_partial_credit_reduces_an_unpaid_invoice_and_can_be_printed(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['price_minor' => 2500, 'unit_cost_minor' => 1200, 'stock' => 3]);
        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 3]])->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $line = $invoice->lines()->sole();
        $data = [
            'kind' => 'credit',
            'condition' => 'resellable',
            'reason' => 'One unused cable',
            'quantity' => 1,
            'submission_id' => (string) Str::uuid(),
        ];
        $this->post(route('service.return', [$invoice, $line]), $data)->assertSessionHasNoErrors();
        $this->assertSame(5000, $invoice->fresh()->balanceMinor());
        $this->assertSame(0, $invoice->fresh()->refunded_minor);
        $this->assertSame(1, $product->fresh()->stock);
        $this->get(route('service.document', SaleReturn::sole()))->assertOk()->assertSee($invoice->number())->assertSeeInOrder(['Applied to invoice balance', 'BDT 25.00', 'Money refunded', 'BDT 0.00']);
        $this->post(route('service.return', [$invoice, $line]), array_merge($data, ['submission_id' => (string) Str::uuid(), 'quantity' => 3]))->assertSessionHasErrors('quantity');
        $this->post(route('payments.store', $invoice), ['amount' => '75', 'method' => 'Cash', 'submission_id' => (string) Str::uuid()])->assertSessionHasErrors('amount');
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSeeInOrder(['Cost of goods sold', 'BDT 24.00', 'Gross profit', 'BDT 26.00']);
    }

    public function test_profit_uses_weighted_cost_for_mixed_purchase_batches(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['price_minor' => 20000]);
        $first = $this->receipt($product, 'BATCH-1', '100.00');
        $this->post(route('purchases.store'), $first)->assertSessionHasNoErrors();
        $this->post(route('purchases.store'), $first)->assertSessionHasNoErrors();
        $this->post(route('purchases.store'), $this->receipt($product, 'BATCH-2', '150.00'))->assertSessionHasNoErrors();

        $this->get(route('inventory.show', $product))->assertOk()->assertSeeInOrder(['Average unit cost', 'BDT 125.00']);
        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 2]])
            ->call('save')->assertHasNoErrors();

        $this->get(route('invoices.show', Invoice::sole()))->assertOk()
            ->assertSeeInOrder(['Cost of goods sold', 'BDT 250.00', 'Gross profit', 'BDT 150.00']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 0, 'inventory_cost_minor' => 0]);
    }

    public function test_partial_bulk_returns_reconcile_to_the_original_sale_cost(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['price_minor' => 2000, 'stock' => 1, 'unit_cost_minor' => 1000]);
        $this->post(route('purchases.store'), $this->receipt($product, 'LOT', '10.01'))->assertSessionHasNoErrors();
        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 2]])
            ->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $line = $invoice->lines()->sole();
        $this->assertSame(2001, $line->cost_total_minor);
        $return = [
            'kind' => 'credit', 'condition' => 'inspection', 'quantity' => 1, 'reason' => 'Customer return',
        ];

        $url = route('service.return', [$invoice, $line]);
        $this->post($url, $return + ['submission_id' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $first = SaleReturn::sole();
        $this->assertSame(1001, $first->cost_reversal_minor);
        $this->assertSame(0, $product->fresh()->stock);

        $this->post(route('service.release', $first))->assertSessionHasNoErrors();
        $this->post($url, array_merge($return, ['condition' => 'resellable', 'submission_id' => (string) Str::uuid()]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 2, 'inventory_cost_minor' => 2001]);
        $this->get(route('invoices.show', $invoice))->assertOk()
            ->assertSeeInOrder(['Cost of goods sold', 'BDT 0.00', 'Gross profit', 'BDT 0.00']);
    }

    public function test_return_registers_the_serial_when_tracking_started_after_the_sale(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 2, 'price_minor' => 15000, 'unit_cost_minor' => 10000]);
        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 1]])
            ->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $line = $invoice->lines()->sole();
        $this->put(route('inventory.update', $product), [
            'name' => $product->name, 'sku' => $product->sku, 'price' => '150', 'unit_cost' => '120',
            'reorder_level' => 1, 'tracks_serials' => 1, 'opening_serials' => 'REMAINING-UNIT',
        ])->assertSessionHasNoErrors();

        $this->get(route('service.form', [$invoice, $line]))->assertOk()
            ->assertSee('This sale predates serial tracking.')
            ->assertDontSee('Replacement serial for an exchange');
        $url = route('service.return', [$invoice, $line]);
        $return = [
            'quantity' => 1, 'kind' => 'credit', 'condition' => 'inspection', 'reason' => 'Customer return',
            'serial' => 'RETURNED-UNIT', 'submission_id' => (string) Str::uuid(),
        ];
        $this->post($url, array_merge($return, ['serial' => 'REMAINING-UNIT']))->assertSessionHasErrors('serial');
        $this->post($url, $return)->assertSessionHasNoErrors();
        $this->post($url, $return)->assertSessionHasNoErrors();

        $record = SaleReturn::sole();
        $this->assertSame('In inspection', $record->returnedSerial()->status());
        $this->assertSame(0, $invoice->fresh()->balanceMinor());
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseCount('serial_sales', 0);
        $this->get(route('service.document', $record))->assertOk()->assertSee('RETURNED-UNIT');
        $this->get(route('invoices.index', ['q' => 'RETURNED-UNIT']))->assertSee($invoice->number());

        $this->post(route('service.release', $record))->assertSessionHasNoErrors();
        $this->post(route('service.release', $record))->assertSessionHasNoErrors();
        $this->assertSame(2, $product->fresh()->stock);
        Livewire::test(InvoiceEditor::class)->set('lines', [
            ['product_id' => $product->id, 'quantity' => 1, 'serial_numbers' => 'RETURNED-UNIT'],
        ])->call('save')->assertHasNoErrors();

        $this->assertSame(10000, SerialSale::sole()->cost_minor);
    }

    public function test_returns_reject_an_item_from_a_different_invoice(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 2]);
        for ($sale = 0; $sale < 2; $sale++) {
            Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 1]])
                ->call('save')->assertHasNoErrors();
        }
        [$first, $second] = Invoice::oldest('id')->get()->all();
        $wrongLine = $second->lines()->sole();

        $this->get(route('service.form', [$first, $wrongLine]))->assertNotFound();
        $this->post(route('service.return', [$first, $wrongLine]), [
            'kind' => 'credit', 'condition' => 'resellable', 'quantity' => 1, 'reason' => 'Returned item',
            'submission_id' => (string) Str::uuid(),
        ])->assertNotFound();

        $this->assertDatabaseCount('sale_returns', 0);
    }

    public function test_quotation_draft_can_add_a_row_before_required_details_are_entered(): void
    {
        $this->actingAs(User::factory()->create());
        $url = route('quotes.create');

        $this->from($url)->post(route('quotes.store'), ['compose' => 'add', 'lines' => [['quantity' => 1]]])
            ->assertRedirect($url)->assertSessionHasNoErrors()->assertSessionHasInput('lines', [
                ['quantity' => 1], ['quantity' => 1],
            ]);

        $this->assertDatabaseCount('quotations', 0);
    }

    public function test_expired_and_wrong_currency_quotes_cannot_post_stock_or_revenue(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 2]);
        $data = [
            'currency' => 'BDT',
            'submission_id' => (string) Str::uuid(),
            'customer' => 'Shop',
            'valid_until' => now()->addDay()->toDateString(),
            'lines' => [['product_id' => $product->id, 'quantity' => 1]],
        ];
        $this->post(route('quotes.store'), $data)->assertSessionHasNoErrors();
        $quote = Quotation::sole();
        $this->travel(3)->days();
        $this->post(route('quotes.accept', $quote))->assertSessionHasErrors('quote');
        $this->travelBack();
        $this->post(route('quotes.accept', $quote))->assertSessionHasNoErrors();
        $this->post(route('quotes.convert', $quote), ['lines' => [['quantity' => 2]]])->assertSessionHasErrors('lines.0.quantity');
        $this->post(route('quotes.convert', $quote), ['lines' => [['quantity' => 0]]])->assertSessionHasErrors('quote');
        BusinessSetting::whereKey(1)->update(['currency' => 'USD']);
        $this->post(route('quotes.convert', $quote), ['lines' => [['quantity' => 1]]])->assertSessionHasErrors('lines');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_quoted_kit_uses_agreed_prices_actual_components_and_labour_only_once(): void
    {
        $this->actingAs(User::factory()->create());
        $camera = Product::factory()->create(['price_minor' => 9100, 'tracks_serials' => true]);
        $this->post(route('purchases.store'), $this->receipt($camera, 'CCTV', '50'))->assertSessionHasNoErrors();
        $service = Product::factory()->create(['is_service' => true, 'price_minor' => 1000, 'unit_cost_minor' => 400]);
        $rows = [['product_id' => $camera->id, 'quantity' => 4, 'price' => '89'], ['product_id' => $service->id, 'quantity' => 1]];
        $kitData = ['action' => 'kit', 'kit_name' => 'Installed CCTV', 'lines' => $rows];
        $this->post(route('quotes.store'), $kitData)->assertSessionHasNoErrors();
        $this->post(route('quotes.store'), $kitData)->assertSessionHasNoErrors();
        $this->post(route('quotes.store'), array_merge($kitData, ['lines' => [$rows[0]]]))->assertSessionHasErrors('kit_name');
        $this->assertDatabaseCount('kits', 1);
        $this->get(route('quotes.index'))->assertOk()->assertSee('Quote this kit');
        $this->get(route('quotes.create', ['kit' => Kit::sole()->id]))->assertOk()->assertSee('Installed CCTV');
        $data = [
            'submission_id' => (string) Str::uuid(),
            'lines' => $rows,
            'currency' => 'BDT',
            'valid_until' => now()->addDays(10)->toDateString(),
            'customer' => 'Rafi',
            'site' => 'Studio',
        ];
        $this->post(route('quotes.store'), $data)->assertSessionHasNoErrors();
        $quote = Quotation::sole();
        $this->assertSame(36600, $quote->total_minor);
        $this->get(route('quotes.show', $quote))->assertOk()->assertSee('Studio');
        $delivery = ['lines' => [['quantity' => 1, 'serial_numbers' => 'CCTV'], ['quantity' => 1]]];
        $this->post(route('quotes.convert', $quote), $delivery)->assertSessionHasErrors('quote');
        $this->post(route('quotes.accept', $quote))->assertSessionHasNoErrors();
        $this->get(route('quotes.show', $quote))->assertOk()->assertSee('Supplied serial numbers');
        $camera->update(['price_minor' => 10500]);
        $this->post(route('quotes.convert', $quote), ['lines' => [['quantity' => 1, 'serial_numbers' => 'WRONG'], ['quantity' => 1]]])->assertSessionHasErrors('lines.0.serial_numbers');
        $this->assertDatabaseCount('invoices', 0);
        $this->post(route('quotes.convert', $quote), $delivery)->assertSessionHasNoErrors();
        $this->post(route('quotes.convert', $quote), $delivery)->assertSessionHasNoErrors();
        $this->assertSame(9900, Invoice::sole()->total_minor);
        $this->assertSame(0, $service->fresh()->stock);
        $this->assertSame(0, $camera->fresh()->stock);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $service->id]);
    }
}
