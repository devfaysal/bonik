<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class SalesProfitTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_profit_uses_the_unit_cost_at_issue_and_accounts_for_quantity_and_losses(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 12:00:00'));
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 10, 'unit_cost_minor' => 135, 'price_minor' => 110]);
        $prior = $this->issue($product, 2);
        $prior->created_at = now()->subMonth();
        $prior->save();

        $invoice = $this->issue($product, 3);
        $product->update(['unit_cost_minor' => 75]);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSeeInOrder([
            'Cost of goods sold', 'BDT 4.05', 'Gross profit', 'BDT -0.75',
        ]);

        $this->issue($product, 5);
        $this->get(route('dashboard'))->assertOk()->assertSeeInOrder([
            'Cost of goods sold', 'BDT 7.80', 'Gross profit', 'BDT 1.00',
        ]);
    }

    public function test_reports_exclude_uncosted_sales_but_count_an_explicit_zero_cost(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 8, 'unit_cost_minor' => null, 'price_minor' => 215]);
        $invoice = $this->issue($product, 3);
        $product->update(['unit_cost_minor' => 0]);

        $this->get(route('invoices.show', $invoice))->assertOk()->assertSeeInOrder([
            'Cost of goods sold', 'Unknown', 'Gross profit', 'Unknown',
            'Figures exclude 1 invoice line with no recorded cost.',
        ]);
        $this->issue($product, 2);
        $this->get(route('dashboard'))->assertOk()->assertSeeInOrder([
            'Cost of goods sold', 'BDT 0.00', 'Gross profit', 'BDT 4.30',
            'Figures exclude 1 invoice line with no recorded cost.',
        ]);
    }

    public function test_unit_cost_accepts_zero_and_rejects_missing_negative_and_sub_cent_inputs(): void
    {
        $this->actingAs(User::factory()->create());
        $attributes = ['name' => 'Sample', 'sku' => 'FREE', 'price' => '1.25', 'reorder_level' => 2];
        foreach ([null, '-0.01', '1.234'] as $cost) {
            $this->post(route('inventory.store'), $attributes + ['unit_cost' => $cost])
                ->assertSessionHasErrors('unit_cost');
        }
        $this->post(route('inventory.store'), $attributes + ['unit_cost' => '0.00'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['sku' => 'FREE', 'unit_cost_minor' => 0, 'price_minor' => 125]);
    }

    private function issue(Product $product, int $quantity): Invoice
    {
        Livewire::test(InvoiceEditor::class)
            ->set('lines', [['product_id' => $product->id, 'quantity' => $quantity]])
            ->call('save')->assertHasNoErrors();

        return Invoice::latest('id')->firstOrFail();
    }
}
