<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_profile_shows_only_the_document_types_the_role_can_view(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => 1]);
        $lines = [['product_id' => $product->id, 'quantity' => 1]];
        Livewire::test(InvoiceEditor::class)->set('customerId', (string) $customer->id)->set('lines', $lines)->call('save')->assertHasNoErrors();
        $this->post(route('quotes.store'), ['customer_id' => $customer->id, 'submission_id' => (string) Str::uuid(),
            'valid_until' => now()->addWeek()->toDateString(), 'currency' => 'BDT', 'lines' => $lines])->assertSessionHasNoErrors();
        $invoiceNumber = Invoice::sole()->number();
        $quoteNumber = 'Quotation #'.Quotation::sole()->id;
        $profile = route('customers.show', $customer);

        $this->actingAs($this->staffWithPermissions(['customers.view']))->get($profile)
            ->assertOk()->assertSee($customer->name)->assertDontSee($invoiceNumber)->assertDontSee($quoteNumber)
            ->assertDontSee('Edit customer')->assertDontSee('New quotation')->assertDontSee('New invoice');
        $this->actingAs($this->staffWithPermissions(['customers.view', 'invoices.view']))->get($profile)
            ->assertOk()->assertSee($invoiceNumber)->assertDontSee($quoteNumber);
        $this->actingAs($this->staffWithPermissions(['customers.view', 'quotes.view']))->get($profile)
            ->assertOk()->assertDontSee($invoiceNumber)->assertSee($quoteNumber);
    }

    public function test_invoice_editor_checks_customer_permissions_for_selection_and_registration(): void
    {
        $this->actingAs($this->staffWithPermissions(['invoices.create']));
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => 1]);
        $lines = [['product_id' => $product->id, 'quantity' => 1]];

        $this->get(route('invoices.create'))->assertOk()->assertDontSee($customer->name)
            ->assertDontSee('Saved customer')->assertDontSee('Save customer for future sales');
        $this->get(route('invoices.create', ['customer_id' => $customer->id]))->assertForbidden();
        Livewire::test(InvoiceEditor::class)->set('customerId', (string) $customer->id)
            ->set('lines', $lines)->call('save')->assertForbidden();
        Livewire::test(InvoiceEditor::class)->set('customer', 'New contact')->set('saveCustomer', true)
            ->set('lines', $lines)->call('save')->assertForbidden();
        $this->assertDatabaseCount('invoices', 0);

        Livewire::test(InvoiceEditor::class)->set('customer', 'New contact')->set('lines', $lines)->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('invoices', ['customer' => 'New contact', 'customer_id' => null]);
        $this->assertDatabaseCount('customers', 1);

        $this->actingAs($this->staffWithPermissions(['invoices.create', 'customers.view']));
        $this->get(route('invoices.create', ['customer_id' => $customer->id]))->assertOk()
            ->assertSee($customer->name)->assertDontSee('Save customer for future sales');
        Livewire::test(InvoiceEditor::class)->set('customer', 'New contact')->set('saveCustomer', true)
            ->set('lines', $lines)->call('save')->assertForbidden();
    }

    public function test_quotation_editor_checks_customer_permissions_for_selection_and_registration(): void
    {
        $this->actingAs($this->staffWithPermissions(['quotes.manage']));
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();
        $data = ['customer' => 'New contact', 'submission_id' => (string) Str::uuid(), 'currency' => 'BDT',
            'valid_until' => now()->addWeek()->toDateString(), 'lines' => [['product_id' => $product->id, 'quantity' => 1]]];

        $this->get(route('quotes.create'))->assertOk()->assertDontSee($customer->name)
            ->assertDontSee('Saved customer')->assertDontSee('Save customer for future sales');
        $this->get(route('quotes.create', ['customer_id' => $customer->id]))->assertForbidden();
        $this->post(route('quotes.store'), $data + ['customer_id' => $customer->id])->assertForbidden();
        $this->post(route('quotes.store'), $data + ['save_customer' => 1])->assertForbidden();
        $this->assertDatabaseCount('quotations', 0);

        $this->post(route('quotes.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('quotations', ['customer' => 'New contact', 'customer_id' => null]);
        $this->assertDatabaseCount('customers', 1);

        $this->actingAs($this->staffWithPermissions(['quotes.manage', 'customers.manage']));
        $this->get(route('quotes.create'))->assertOk()->assertDontSee($customer->name)->assertSee('Save customer for future sales');
        $this->post(route('quotes.store'), $data + ['customer_id' => $customer->id])->assertForbidden();
        $this->post(route('quotes.store'), array_merge($data, ['submission_id' => (string) Str::uuid(), 'save_customer' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['name' => 'New contact']);
    }

    public function test_directory_search_and_edits_preserve_document_snapshots(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('customers.create'))->assertOk();
        $this->post(route('customers.store'), ['name' => 'Ayesha', 'phone' => '01712-345678'])->assertSessionHasNoErrors();
        $customer = Customer::sole();
        $this->assertSame('01712345678', $customer->phone);
        $this->get(route('customers.index', ['q' => '01712-345']))->assertOk()->assertSee('Ayesha');
        $other = Customer::factory()->create(['name' => 'Other contact', 'phone' => $customer->phone]);
        $product = Product::factory()->create(['stock' => 2]);
        $lines = [['product_id' => $product->id, 'quantity' => 1]];
        Livewire::test(InvoiceEditor::class)->set('customerId', (string) $customer->id)
            ->set('customer', 'Different name')->set('customerPhone', 'invalid')->set('lines', $lines)
            ->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertSame($customer->id, $invoice->customer_id);
        $this->assertSame('Ayesha', $invoice->customer);
        $this->assertSame('01712345678', $invoice->customer_phone);
        $this->put(route('customers.update', $customer), ['name' => $other->name, 'phone' => $other->phone])->assertSessionHasErrors('phone');
        $this->put(route('customers.update', $customer), ['name' => 'Ayesha Rahman', 'phone' => '01876543210'])->assertSessionHasNoErrors();
        $this->get(route('customers.show', $customer))->assertOk()->assertSee('Ayesha Rahman')->assertSee($invoice->number());
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Ayesha')->assertDontSee('Ayesha Rahman')->assertSee('01712345678');
        $this->get(route('customers.edit', $customer))->assertOk()->assertSee('01876543210');
    }

    public function test_new_customer_is_saved_only_on_successful_opt_in_and_walk_ins_remain_anonymous(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 3]);
        $lines = [['product_id' => $product->id, 'quantity' => 1]];
        $editor = Livewire::test(InvoiceEditor::class)->set('saveCustomer', true)->set('lines', $lines);
        $editor->call('save')->assertHasErrors('customer');
        $editor->set('customer', 'Mina')->set('lines.0.quantity', 4)->call('save')->assertHasErrors('lines.0.quantity');
        $this->assertDatabaseCount('customers', 0);
        $editor->set('lines', $lines)->call('save')->assertHasNoErrors();
        $editor->call('save')->assertHasNoErrors();
        $this->assertSame(Customer::sole()->id, Invoice::sole()->customer_id);
        Livewire::test(InvoiceEditor::class)->set('lines', $lines)->call('save')->assertHasNoErrors();
        $walkIn = Invoice::latest('id')->first();
        $this->assertNull($walkIn->customer_id);
        $this->post(route('customers.from-invoice', $walkIn))->assertSessionHasErrors('customer');
        Livewire::test(InvoiceEditor::class)->set('customerId', '999999')->set('lines', $lines)->call('save')->assertHasErrors('customerId');
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_quotes_reuse_saved_customers_and_keep_the_accepted_contact_on_conversion(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 3]);
        $data = ['customer' => 'Farah', 'customer_phone' => '01612 345678', 'save_customer' => 1, 'customer_id' => '', 'submission_id' => (string) Str::uuid(),
            'valid_until' => now()->addWeek()->toDateString(), 'currency' => 'BDT', 'lines' => [['product_id' => $product->id, 'quantity' => 1]]];
        $this->post(route('quotes.store'), $data)->assertSessionHasNoErrors();
        $quote = Quotation::sole();
        $customer = Customer::sole();
        $this->assertSame($customer->id, $quote->customer_id);
        $this->get(route('quotes.create', ['customer_id' => $customer->id]))->assertOk()->assertSee('Farah');
        $this->post(route('quotes.store'), array_merge($data, ['submission_id' => (string) Str::uuid(), 'customer_id' => $customer->id, 'customer' => 'ignore', 'customer_phone' => 'invalid']))->assertSessionHasNoErrors();
        $this->assertSame('Farah', Quotation::latest('id')->first()->customer);
        $this->put(route('customers.update', $customer), ['name' => 'Farah Khan', 'phone' => '01912345678'])->assertSessionHasNoErrors();
        $this->post(route('quotes.accept', $quote))->assertSessionHasNoErrors();
        $this->post(route('quotes.convert', $quote), ['lines' => [['quantity' => 1]]])->assertSessionHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertSame([$customer->id, 'Farah', '01612345678'], [$invoice->customer_id, $invoice->customer, $invoice->customer_phone]);
        $this->get(route('customers.show', $customer))->assertOk()->assertSee('Quotation #'.$quote->id)->assertSee($invoice->number());
    }

    public function test_saving_an_old_sale_links_its_source_quotation_once(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 1]);
        $this->post(route('quotes.store'), ['submission_id' => (string) Str::uuid(), 'customer' => 'Mira',
            'valid_until' => now()->addWeek()->toDateString(), 'currency' => 'BDT', 'lines' => [['product_id' => $product->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $quote = Quotation::sole();
        $this->post(route('quotes.accept', $quote));
        $this->post(route('quotes.convert', $quote), ['lines' => [['quantity' => 1]]])->assertSessionHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertNull($invoice->customer_id);
        $this->actingAs($this->staffWithPermissions(['customers.manage']));
        $this->post(route('customers.from-invoice', $invoice))->assertForbidden();
        $this->post(route('customers.from-quote', $quote))->assertForbidden();
        $this->actingAs($this->staffWithPermissions(['invoices.view', 'quotes.view']));
        $this->get(route('invoices.show', $invoice))->assertOk()->assertDontSee('Save customer');
        $this->get(route('quotes.show', $quote))->assertOk()->assertDontSee('Save customer');
        $this->post(route('customers.from-invoice', $invoice))->assertForbidden();
        $this->post(route('customers.from-quote', $quote))->assertForbidden();
        $this->assertDatabaseCount('customers', 0);

        $this->actingAs($this->staffWithPermissions(['customers.manage', 'customers.view', 'invoices.view', 'quotes.view']));
        $this->get(route('invoices.show', $invoice))->assertSee('Save customer');
        $this->post(route('customers.from-invoice', $invoice))->assertSessionHasNoErrors();
        $this->post(route('customers.from-quote', $quote))->assertSessionHasNoErrors();
        $customer = Customer::sole();
        $this->assertSame($customer->id, $invoice->fresh()->customer_id);
        $this->assertSame($customer->id, $quote->fresh()->customer_id);
    }

    /** @param list<string> $permissions */
    private function staffWithPermissions(array $permissions): User
    {
        $staff = User::factory()->create();
        $role = Role::create(['name' => 'staff-'.$staff->id, 'guard_name' => AccessControl::GUARD]);
        $role->syncPermissions($permissions);
        $staff->syncRoles([$role]);

        return $staff;
    }
}
