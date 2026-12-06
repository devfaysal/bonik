<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_active_administrators_are_authorized_to_view_the_audit_log(): void
    {
        $admin = User::factory()->administrator()->create();
        $inactiveAdmin = User::factory()->administrator()->create(['is_active' => false]);
        $manager = User::factory()->manager()->create();
        $cashier = User::factory()->cashier()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', Activity::class));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('viewAny', Activity::class));
        $this->assertFalse(Gate::forUser($manager)->allows('viewAny', Activity::class));
        $this->assertFalse(Gate::forUser($cashier)->allows('viewAny', Activity::class));

        $this->get(route('audit.index'))->assertRedirect(route('login'));
        $this->actingAs($manager)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('audit.index'))->assertOk()->assertSee('Audit log');
    }

    public function test_authentication_and_password_events_are_logged_without_exposing_secrets(): void
    {
        $cashier = User::factory()->cashier()->create(['email' => 'cashier@example.test']);
        Activity::query()->delete();

        $this->post(route('login.store'), ['email' => 'cashier@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $failed = Activity::where('log_name', 'auth')->where('event', 'login_failed')->sole();
        $this->assertNull($failed->causer_id);
        $this->assertSame('cashier@example.test', $failed->getProperty('email'));
        $this->assertNotNull($failed->getProperty('ip'));

        $this->post(route('login.store'), ['email' => 'cashier@example.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $login = Activity::where('log_name', 'auth')->where('event', 'login')->sole();
        $this->assertSame($cashier->id, $login->causer_id);

        $newPassword = 'updated-secret-password';
        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('account.password'));

        $passwordChange = Activity::where('log_name', 'auth')->where('event', 'password_changed')->sole();
        $this->assertSame($cashier->id, $passwordChange->causer_id);
        $serializedLogs = json_encode(Activity::all()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($newPassword, $serializedLogs);
        $this->assertStringNotContainsString($cashier->fresh()->password, $serializedLogs);

        Auth::forgetGuards();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'logout',
            'causer_id' => $cashier->id,
        ]);
    }

    public function test_inventory_sales_and_staff_changes_are_recorded_and_filterable(): void
    {
        $admin = User::factory()->administrator()->create(['name' => 'Lead Admin']);
        $manager = User::factory()->manager()->create(['name' => 'Floor Manager']);
        Activity::query()->delete();

        $this->actingAs($manager);
        $this->post(route('inventory.store'), [
            'name' => 'USB-C Dock',
            'sku' => 'DOCK-01',
            'price' => '45.00',
            'unit_cost' => '30.00',
            'reorder_level' => 2,
        ])->assertRedirect();

        $product = Product::where('sku', 'DOCK-01')->sole();
        $this->put(route('inventory.update', $product), [
            'name' => 'USB-C Pro Dock',
            'sku' => 'DOCK-01',
            'price' => '50.00',
            'unit_cost' => '30.00',
            'reorder_level' => 2,
        ])->assertRedirect();

        $updateEntry = Activity::where('log_name', 'inventory')
            ->where('subject_type', Product::class)
            ->where('subject_id', $product->id)
            ->where('event', 'updated')
            ->sole();
        $this->assertSame($manager->id, $updateEntry->causer_id);
        $this->assertSame('USB-C Dock', $updateEntry->attribute_changes['old']['name']);
        $this->assertSame('USB-C Pro Dock', $updateEntry->attribute_changes['attributes']['name']);

        $this->post(route('inventory.adjust', $product), [
            'direction' => 'in',
            'quantity' => 5,
            'reason' => 'Initial count',
            'submission_id' => (string) Str::uuid(),
        ])->assertRedirect();

        $adjustment = Activity::where('log_name', 'inventory')->where('event', 'stock_adjusted')->sole();
        $this->assertSame(5, $adjustment->getProperty('quantity'));
        $this->assertSame('Initial count', $adjustment->getProperty('reason'));

        Livewire::test(InvoiceEditor::class)
            ->set('lines', [['product_id' => $product->id, 'quantity' => 2]])
            ->call('save')
            ->assertHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'sales',
            'subject_type' => Invoice::class,
            'subject_id' => $invoice->id,
            'causer_id' => $manager->id,
        ]);

        $this->actingAs($admin);
        $this->put(route('staff.update', $manager), [
            'name' => $manager->name,
            'email' => $manager->email,
            'role' => 'cashier',
            'is_active' => '1',
            'password' => 'reset-staff-password',
            'password_confirmation' => 'reset-staff-password',
        ])->assertRedirect(route('staff.index'));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'staff',
            'subject_type' => User::class,
            'subject_id' => $manager->id,
            'event' => 'role_changed',
            'causer_id' => $admin->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'staff',
            'subject_type' => User::class,
            'subject_id' => $manager->id,
            'event' => 'password_reset',
            'causer_id' => $admin->id,
        ]);

        $this->get(route('audit.index', ['log' => 'inventory', 'causer_id' => $manager->id, 'q' => 'Stock adjusted']))
            ->assertOk()
            ->assertSee('Stock adjusted')
            ->assertDontSee('Staff role changed');

        $this->get(route('audit.index', ['log' => 'invalid-category']))
            ->assertSessionHasErrors('log');
    }
}
