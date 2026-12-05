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

class BusinessWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_workspace_requires_login_and_an_operator_can_sign_in_and_out(): void
    {
        $user = User::factory()->create();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Business overview');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('invoices.create'))->assertRedirect(route('login'));
        $this->post(route('inventory.store'))->assertRedirect(route('login'));
    }

    public function test_product_receipts_and_adjustments_keep_a_history_and_prevent_negative_stock(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post(route('inventory.store'), [
            'sku' => 'P-001', 'name' => 'Notebook', 'price' => '19.05', 'unit_cost' => '12.07', 'reorder_level' => 2,
            'stock' => 999,
        ])->assertSessionHasNoErrors();
        $product = Product::sole();
        $this->assertSame(0, $product->stock);
        $this->assertSame(1905, $product->price_minor);
        $this->assertSame(1207, $product->unit_cost_minor);
        $receipt = ['direction' => 'in', 'quantity' => 3, 'reason' => 'Opening stock', 'submission_id' => (string) Str::uuid()];
        $url = route('inventory.adjust', $product);
        $this->post($url, $receipt)->assertRedirect(route('inventory.show', $product));
        $this->post($url, $receipt)->assertSessionHasNoErrors();
        $this->assertSame(3, $product->fresh()->stock);
        $this->post($url, ['direction' => 'out', 'quantity' => 4, 'reason' => 'Damaged', 'submission_id' => (string) Str::uuid()])
            ->assertSessionHasErrors('quantity');
        $this->post($url, ['direction' => 'out', 'quantity' => 1, 'reason' => 'Damaged', 'submission_id' => (string) Str::uuid()])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->get(route('inventory.show', $product))->assertOk()->assertSee('Opening stock')->assertSee('Damaged');
        $this->get(route('dashboard'))->assertOk()->assertSee('Notebook');
        $this->get(route('inventory.index', ['q' => 'P-001']))->assertOk()->assertSee('Notebook');
        $this->get(route('inventory.index', ['q' => 'missing']))->assertOk()->assertDontSee('Notebook');
        $this->get(route('inventory.edit', $product))->assertOk()->assertSee('Notebook');
        $this->get(route('inventory.create'))->assertOk();
    }

    public function test_issued_invoice_preserves_prices_and_tracks_partial_and_final_payments(): void
    {
        $this->actingAs(User::factory()->create());
        $first = Product::factory()->create(['name' => 'Paper', 'price_minor' => 1205, 'stock' => 10]);
        $second = Product::factory()->create(['name' => 'Envelope', 'price_minor' => 25, 'stock' => 7]);
        $lines = [
            'paper' => ['product_id' => $first->id, 'quantity' => 2],
            'envelope' => ['product_id' => $second->id, 'quantity' => 4],
        ];
        $this->get(route('invoices.create'))->assertOk()->assertSeeLivewire(InvoiceEditor::class);
        $editor = Livewire::test(InvoiceEditor::class)->set('customer', 'Mina & Co.')->set('lines', $lines);
        $editor->assertSee('BDT 25.10')->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $editor->assertRedirect(route('invoices.show', $invoice));
        $editor->call('save')->assertHasNoErrors();
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertSame(8, $first->fresh()->stock);
        $this->assertSame(3, $second->fresh()->stock);
        $this->assertSame(2510, $invoice->total_minor);

        $this->put(route('inventory.update', $first), [
            'name' => 'New paper', 'price' => '20.50', 'unit_cost' => '8.00', 'sku' => $first->sku, 'reorder_level' => 1,
        ])->assertSessionHasNoErrors();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Paper')->assertSee('BDT 12.05')->assertDontSee('New paper');
        $this->get(route('invoices.index', ['q' => $invoice->number()]))->assertOk()->assertSee('Mina &amp; Co.', false);

        $url = route('payments.store', $invoice);
        $payment = ['amount' => '10.01', 'method' => 'Cash', 'submission_id' => (string) Str::uuid()];
        $this->post($url, $payment)->assertRedirect(route('invoices.show', $invoice));
        $this->post($url, $payment)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payments', 1);
        $this->get(route('invoices.show', $invoice))->assertSee('Part paid')->assertSee('BDT 15.09');
        $this->post($url, ['amount' => '15.10', 'method' => 'Cash', 'submission_id' => (string) Str::uuid()])
            ->assertSessionHasErrors('amount');
        $this->post($url, ['amount' => '15.09', 'method' => 'Bank transfer', 'reference' => 'Deposit 9', 'submission_id' => (string) Str::uuid()])
            ->assertSessionHasNoErrors();
        $this->get(route('invoices.show', $invoice))->assertSee('Paid')->assertDontSee('Record payment');
        $this->get(route('payments.index'))->assertOk()->assertSee('Deposit 9')->assertSee('BDT 10.01');
        $this->get(route('dashboard'))->assertOk()->assertSee('BDT 25.10')->assertSee('BDT 0.00');
    }

    public function test_insufficient_stock_rolls_back_the_entire_invoice(): void
    {
        $this->actingAs(User::factory()->create());
        $first = Product::factory()->create(['stock' => 5]);
        $second = Product::factory()->create(['stock' => 1]);
        $editor = Livewire::test(InvoiceEditor::class)->set('lines', [
            'first' => ['product_id' => $first->id, 'quantity' => 4],
            'second' => ['product_id' => $second->id, 'quantity' => 2],
        ])->call('save')->assertHasErrors('lines.second.quantity');
        $this->assertSame(1, substr_count(strip_tags($editor->html()), 'There is insufficient stock for this item.'));
        $this->assertSame(5, $first->fresh()->stock);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('invoice_lines', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_invalid_or_duplicate_invoice_items_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 20]);
        Livewire::test(InvoiceEditor::class)->set('lines', [
            'first' => ['product_id' => $product->id, 'quantity' => -5],
            'second' => ['product_id' => $product->id, 'quantity' => 2, 'unit_price_minor' => 1],
        ])->call('save')->assertHasErrors(['lines.first.quantity', 'lines.first.product_id', 'lines.second']);
        $this->assertSame(20, $product->fresh()->stock);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_operator_can_be_provisioned_without_a_public_registration_page(): void
    {
        $this->artisan('bonik:user')
            ->expectsQuestion('Name', 'Operator')
            ->expectsQuestion('Email', 'operator@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'local-test-passphrase')
            ->expectsQuestion('Confirm password', 'local-test-passphrase')
            ->assertSuccessful();
        $this->post(route('login.store'), ['email' => 'operator@example.test', 'password' => 'local-test-passphrase'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }
}
