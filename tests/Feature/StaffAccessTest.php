<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_cli_can_create_the_first_administrator(): void
    {
        $this->artisan('bonik:user')
            ->expectsQuestion('Name', 'Shop Owner')
            ->expectsQuestion('Email', 'owner@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'initial password')
            ->expectsQuestion('Confirm password', 'initial password')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'owner@example.test', 'is_active' => true]);
        $this->assertTrue(User::where('email', 'owner@example.test')->sole()->hasRole('administrator'));
    }

    public function test_administrator_can_create_and_update_staff_but_cannot_disable_their_own_account(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $attributes = [
            'name' => 'Shop Assistant',
            'email' => 'assistant@example.test',
            'role' => 'cashier',
            'is_active' => '1',
        ];
        $password = 'initial password';

        $this->get(route('staff.create'))->assertOk()->assertSee('Cashier');
        $this->post(route('staff.store'), $attributes + [
            'password' => $password, 'password_confirmation' => $password, 'session_version' => 55,
        ])->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $staff = User::where('email', $attributes['email'])->sole();
        $this->assertTrue(Hash::check($password, $staff->password));
        $this->assertSame(0, $staff->session_version);
        $this->get(route('staff.index'))->assertOk()->assertSee('Shop Assistant');
        $this->get(route('staff.edit', $staff))->assertOk()->assertSee('Shop Assistant');

        $this->put(route('staff.update', $staff), array_replace($attributes, ['role' => 'manager']))
            ->assertRedirect(route('staff.index'));
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'session_version' => 1]);
        $this->assertTrue($staff->fresh()->hasRole('manager'));
        $this->assertSame($staff->password, $staff->fresh()->password);

        $this->put(route('staff.update', $owner), [
            'name' => $owner->name, 'email' => $owner->email, 'role' => 'cashier', 'is_active' => '0',
        ])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'is_active' => true]);
        $this->assertTrue($owner->fresh()->hasRole('administrator'));
    }

    public function test_staff_form_lists_available_roles_without_per_user_permission_overrides(): void
    {
        $owner = User::factory()->administrator()->create();
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($owner)->get(route('staff.create'))
            ->assertOk()
            ->assertSee('Cashier')
            ->assertDontSee('Additional permissions');

        $this->actingAs($owner)->get(route('staff.edit', $cashier))
            ->assertOk()
            ->assertDontSee('Additional permissions');
    }

    public function test_a_staff_permission_alone_does_not_allow_assigning_administrator_roles(): void
    {
        $cashier = User::factory()->cashier()->create();
        $cashier->givePermissionTo('staff.manage');

        $this->actingAs($cashier)->get(route('staff.index'))->assertForbidden();
        $this->post(route('staff.store'), [])->assertForbidden();
    }

    public function test_missing_permission_definitions_deny_restricted_actions(): void
    {
        $operator = User::create(['name' => 'Operator', 'email' => 'operator@example.test', 'password' => 'example password']);

        $this->actingAs($operator)->get(route('dashboard'))->assertOk()->assertDontSee('Profit this month');
        $this->get(route('inventory.create'))->assertForbidden();
    }

    public function test_role_with_no_permissions_cannot_access_protected_resources(): void
    {
        $restrictedRole = Role::create(['name' => 'trainee', 'guard_name' => AccessControl::GUARD]);
        $trainee = User::factory()->create();
        $trainee->syncRoles([$restrictedRole]);
        $product = Product::factory()->create();

        $this->actingAs($trainee);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No workspace modules are assigned to your role yet.')
            ->assertDontSee('Sales invoices')
            ->assertDontSee('Customers')
            ->assertDontSee('Inventory')
            ->assertDontSee('Quotations')
            ->assertDontSee('After-sales')
            ->assertDontSee('Payments');

        $this->get(route('invoices.index'))->assertForbidden();
        $this->get(route('invoices.create'))->assertForbidden();
        $this->get(route('customers.index'))->assertForbidden();
        $this->get(route('inventory.index'))->assertForbidden();
        $this->get(route('inventory.show', $product))->assertForbidden();
        $this->get(route('quotes.index'))->assertForbidden();
        $this->get(route('service.index'))->assertForbidden();
        $this->get(route('payments.index'))->assertForbidden();
        $this->get(route('purchases.index'))->assertForbidden();
        $this->get(route('staff.index'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();
        $this->get(route('audit.index'))->assertForbidden();
        $this->get(route('settings.business'))->assertForbidden();
    }

    public function test_cashier_with_sales_permissions_can_issue_and_collect_sales_but_cannot_change_stock_or_post_returns(): void
    {
        $cashier = User::factory()->cashier()->create();
        $product = Product::factory()->create(['stock' => 2, 'unit_cost_minor' => 12345, 'price_minor' => 20000]);
        $this->actingAs($cashier);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Profit this month');
        $this->get(route('inventory.show', $product))->assertOk()->assertDontSee('123.45')->assertDontSee('Edit product');
        $this->get(route('inventory.create'))->assertForbidden();
        $this->post(route('inventory.adjust', $product), [])->assertForbidden();
        $this->get(route('purchases.index'))->assertForbidden();
        $this->post(route('staff.store'), [])->assertForbidden();
        $this->put(route('settings.business.update'), [])->assertForbidden();

        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 1]])
            ->call('save')->assertHasNoErrors();
        $invoice = Invoice::sole();
        $this->post(route('payments.store', $invoice), [
            'amount' => '100.00', 'method' => 'Cash', 'submission_id' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
        $this->post(route('service.return', [$invoice, $invoice->lines()->sole()]), [])->assertForbidden();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertDontSee('Invoice profitability');

        $manager = User::factory()->manager()->create();
        $this->actingAs($manager)->get(route('staff.index'))->assertForbidden();
        $this->put(route('staff.update', $manager), ['role' => 'administrator'])->assertForbidden();
        $this->get(route('settings.business'))->assertForbidden();
        $this->get(route('purchases.index'))->assertOk();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Invoice profitability');
        $this->post(route('service.return', [$invoice, $invoice->lines()->sole()]), [
            'kind' => 'credit', 'condition' => 'inspection', 'reason' => 'Returned item', 'quantity' => 1,
            'refund_method' => 'Cash', 'submission_id' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sale_returns', ['invoice_id' => $invoice->id, 'refund_minor' => 10000]);
    }

    public function test_disabling_and_reenabling_an_account_revokes_the_old_session(): void
    {
        $owner = User::factory()->create();
        $cashier = User::factory()->cashier()->create();
        $cashier->givePermissionTo('invoices.create');
        $attributes = ['name' => $cashier->name, 'email' => $cashier->email, 'role' => 'cashier'];
        $this->actingAs($owner)->put(route('staff.update', $cashier), $attributes + ['is_active' => '0'])
            ->assertSessionHasNoErrors();

        $this->actingAs($cashier->fresh())->get(route('invoices.create'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $cashier->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($owner)->put(route('staff.update', $cashier), $attributes + ['is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->actingAs($cashier->fresh())->withSession(['staff_session_version' => 0])
            ->get(route('invoices.create'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $cashier->email, 'password' => 'password'])->assertRedirect();
        $this->get(route('invoices.create'))->assertOk();
    }

    public function test_disabled_cashier_cannot_submit_an_open_invoice_editor(): void
    {
        $owner = User::factory()->create();
        $cashier = User::factory()->cashier()->create();
        $cashier->givePermissionTo('invoices.create');
        $product = Product::factory()->create(['stock' => 1]);
        $this->actingAs($cashier);
        $page = $this->get(route('invoices.create'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $match);
        $snapshot = html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
        $lineKey = array_key_first(json_decode($snapshot, true)['data']['lines'][0]);

        $this->actingAs($owner)->put(route('staff.update', $cashier), [
            'name' => $cashier->name, 'email' => $cashier->email, 'role' => 'cashier', 'is_active' => '0',
        ])->assertSessionHasNoErrors();

        $this->actingAs($cashier->fresh())->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => ["lines.$lineKey.product_id" => $product->id],
                'calls' => [['path' => '', 'method' => 'save', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true'])->assertUnauthorized();

        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_staff_can_change_their_own_password_and_keep_the_current_session(): void
    {
        $cashier = User::factory()->cashier()->create();
        $attributes = ['password' => 'a different password', 'password_confirmation' => 'a different password'];

        $this->post(route('login.store'), ['email' => $cashier->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->put(route('account.password.update'), $attributes + ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('account.password.update'), $attributes + ['current_password' => 'password'])
            ->assertRedirect(route('account.password'))->assertSessionHasNoErrors();

        Auth::forgetGuards();
        $this->get(route('account.password'))->assertOk();
        $this->assertTrue(Hash::check($attributes['password'], $cashier->fresh()->password));
    }
}
