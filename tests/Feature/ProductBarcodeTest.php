<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductBarcodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_supplier_codes_preserve_leading_zeroes_and_internal_codes_survive_product_edits(): void
    {
        $this->actingAs(User::factory()->create());
        $attrs = ['name' => 'Pen', 'sku' => 'BLUE', 'price' => '12.50', 'unit_cost' => '6.25', 'reorder_level' => 1];
        $this->post(route('inventory.store'), $attrs + ['supplier_barcode' => '001122334455'])->assertSessionHasNoErrors();
        $product = Product::sole();
        $internal = $product->labelBarcode();
        $this->assertSame('001122334455', $product->supplier_barcode);
        $other = Product::factory()->create();
        foreach (['001122334455', $internal, 'bnk-manual'] as $invalid) {
            $this->put(route('inventory.update', $other), array_merge($attrs, ['sku' => 'RED', 'supplier_barcode' => $invalid]))
                ->assertSessionHasErrors('supplier_barcode');
        }
        foreach ([$internal, '001122334455'] as $barcode) {
            $this->get(route('inventory.index', ['q' => $barcode]))->assertOk()->assertSee('BLUE')->assertDontSee($other->sku);
        }
        $this->put(route('inventory.update', $product), array_merge($attrs, ['sku' => 'PEN', 'supplier_barcode' => 'AB-002']))
            ->assertSessionHasNoErrors();
        $this->assertSame($internal, $product->fresh()->labelBarcode());
        $this->get(route('inventory.index', ['q' => '001122334455']))->assertSee('No matching products.');
    }

    public function test_printed_tags_use_selling_price_and_leave_stock_and_financial_records_untouched(): void
    {
        $product = Product::factory()->create(['price_minor' => 2150, 'unit_cost_minor' => 1437, 'stock' => 5]);
        $url = route('inventory.price-tags', $product);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $response = $this->get($url.'?copies=15&format=a4')->assertOk()->assertSee('BDT 21.50')->assertDontSee('BDT 14.37')
            ->assertSee($product->labelBarcode())->assertSee('data:image/svg+xml;base64,', false);
        $this->assertSame(15, substr_count($response->getContent(), '<article class="price-tag">'));
        $this->get($url.'?copies=2&format=roll')->assertOk()->assertSee('76.2mm 50.8mm');
        $this->get($url.'?copies=201&format=other')->assertSessionHasErrors(['copies', 'format']);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_scanning_builds_a_draft_and_issuing_posts_the_sale_once(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 2, 'price_minor' => 320, 'unit_cost_minor' => 112, 'supplier_barcode' => '0000123']);
        $other = Product::factory()->create(['stock' => 1, 'price_minor' => 150, 'unit_cost_minor' => 95]);
        $editor = Livewire::test(InvoiceEditor::class);
        $editor->call('scan', '123')->assertHasErrors('scanCode');
        $editor->call('scan', '0000123')->assertHasNoErrors();
        $editor->call('scan', $product->labelBarcode())->assertHasNoErrors();
        $editor->call('scan', $product->labelBarcode())->assertHasErrors('scanCode');
        $editor->call('scan', $other->labelBarcode())->assertHasNoErrors();
        $this->assertSame([2, 1], array_column($editor->get('lines'), 'quantity'));
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('invoices', 0);

        $editor->call('save')->assertHasNoErrors();
        $editor->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertSame(790, $invoice->total_minor);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame(0, $other->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('payments', 0);
        $this->get(route('invoices.show', $invoice))->assertSeeInOrder(['Cost of goods sold', 'BDT 3.19', 'Gross profit', 'BDT 4.71']);
    }
}
