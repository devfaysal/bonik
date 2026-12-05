<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SerialStockTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_receipt_and_sale_preserve_the_units_identity_through_to_the_printable_invoice(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post(route('inventory.store'), [
            'name' => 'Router', 'sku' => 'RT-01', 'price' => '45.00', 'unit_cost' => '30.00',
            'reorder_level' => 1, 'tracks_serials' => 1,
        ])->assertSessionHasNoErrors();
        $product = Product::sole();
        $this->assertTrue($product->tracks_serials);
        $receipt = $this->movement('in', 3, "0001\r\n0002\r\n0003\n");
        $this->post(route('inventory.adjust', $product), $receipt)->assertSessionHasNoErrors();
        $this->post(route('inventory.adjust', $product), $receipt)->assertSessionHasNoErrors();
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseCount('product_serials', 3);

        $editor = Livewire::test(InvoiceEditor::class)->set('customer', 'Mina')
            ->call('scan', $product->labelBarcode())->assertSee('Unit serial numbers');
        $key = array_key_first($editor->get('lines'));
        $editor->set("lines.$key.serial_numbers", '0002')->call('scan', $product->labelBarcode())
            ->assertSet("lines.$key.serial_numbers", '0002')->call('save')->assertHasErrors("lines.$key.serial_numbers");
        $editor->set("lines.$key.serial_numbers", "0002\n0001")->call('save')->assertHasNoErrors();
        $editor->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertSame(9000, $invoice->total_minor);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertSame(['0003'], $product->serials()->whereNull('outgoing_movement_id')->pluck('number')->all());
        $this->assertDatabaseCount('stock_movements', 2);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('S/N 0001')->assertSee('S/N 0002')->assertDontSee('S/N 0003');
        $this->get(route('invoices.index', ['q' => '0002']))->assertOk()->assertSee($invoice->number());
        $this->get(route('inventory.show', ['product' => $product, 'serial' => '0002']))
            ->assertOk()->assertSee('Sold')->assertSee('Mina')->assertSee('Warehouse receipt');
        Livewire::test(InvoiceEditor::class)->set('lines', [
            'line' => ['product_id' => $product->id, 'quantity' => 1, 'serial_numbers' => '0001'],
        ])->call('save')->assertHasErrors('lines.line.serial_numbers');
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_stock_adjustments_validate_exact_serials_and_roll_back_on_errors(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['tracks_serials' => true]);
        $other = Product::factory()->create(['tracks_serials' => true]);
        $url = route('inventory.adjust', $product);
        foreach ([null, 'ONE', "A\nA", str_repeat('x', 101)."\nB"] as $bad) {
            $this->post($url, $this->movement('in', 2, $bad))->assertSessionHasErrors('serial_numbers');
        }
        $this->assertDatabaseCount('stock_movements', 0);
        $this->post($url, $this->movement('in', 2, "ABC\nabc"))->assertSessionHasNoErrors();
        $this->post(route('inventory.adjust', $other), $this->movement('in', 2, "ABC\nOTHER"))->assertSessionHasNoErrors();
        $this->post($url, $this->movement('in', 2, "NEW\nABC"))->assertSessionHasErrors('serial_numbers');
        $this->post($url, $this->movement('out', 2, "ABC\nOTHER"))->assertSessionHasErrors('serial_numbers');
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('product_serials', 4);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->post($url, $this->movement('out', 1, 'ABC'))->assertSessionHasNoErrors();
        $this->post($url, $this->movement('out', 1, 'ABC'))->assertSessionHasErrors('serial_numbers');
        $this->assertSame(1, $product->fresh()->stock);
        $this->get(route('inventory.show', ['product' => $product, 'serial' => 'ABC']))
            ->assertSee('Removed')->assertSee('Damaged packaging');
        $this->get(route('inventory.index', ['q' => 'ABC']))->assertSee($product->sku)->assertSee($other->sku)
            ->assertSee(route('inventory.show', ['product' => $product, 'serial' => 'ABC']));
    }

    public function test_existing_stock_is_registered_without_a_second_receipt(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create();
        $this->post(route('inventory.adjust', $product), $this->movement('in', 2, null))->assertSessionHasNoErrors();
        $attrs = ['name' => 'Laptop', 'sku' => $product->sku, 'price' => '150', 'unit_cost' => '100', 'reorder_level' => 1, 'tracks_serials' => 1];
        $url = route('inventory.update', $product);
        $this->put($url, $attrs + ['opening_serials' => 'SER-1'])->assertSessionHasErrors('opening_serials');
        $this->assertFalse($product->fresh()->tracks_serials);
        $this->put($url, $attrs + ['opening_serials' => "SER-1\nSER-2"])->assertSessionHasNoErrors();
        $this->assertTrue($product->fresh()->tracks_serials);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('product_serials', 2);
        $this->get(route('inventory.show', $product))->assertSee('Opening balance')->assertSee('SER-2');
        $this->put($url, $attrs + ['opening_serials' => "SER-1\nSER-2"])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_serials', 2);
    }

    private function movement(string $direction, int $quantity, ?string $serials): array
    {
        return ['direction' => $direction, 'quantity' => $quantity, 'serial_numbers' => $serials,
            'reason' => $direction === 'in' ? 'Warehouse receipt' : 'Damaged packaging', 'submission_id' => (string) Str::uuid()];
    }
}
