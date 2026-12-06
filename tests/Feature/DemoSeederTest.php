<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Kit;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\WarrantyClaim;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_seeder_populates_realistic_workspace_data(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertTrue(User::where('email', 'admin@bonik.test')->sole()->hasRole('administrator'));
        $this->assertTrue(User::where('email', 'manager@bonik.test')->sole()->hasRole('manager'));
        $cashier = User::where('email', 'cashier@bonik.test')->sole();
        $this->assertTrue($cashier->hasRole('cashier'));
        $this->assertTrue($cashier->hasAllPermissions(['invoices.view', 'invoices.create', 'payments.view', 'payments.create', 'customers.view', 'customers.manage', 'inventory.view', 'quotes.view', 'quotes.manage', 'service.view', 'warranty.create']));
        $this->assertFalse($cashier->hasAnyPermission(['profit.view', 'inventory.manage', 'purchases.manage', 'staff.manage', 'audit.view']));

        $this->assertSame(11, Product::count());
        $this->assertSame(3, Purchase::count());
        $this->assertSame(4, Customer::count());
        $this->assertSame(4, Invoice::count());
        $this->assertSame(1, SaleReturn::count());
        $this->assertSame(1, WarrantyClaim::count());
        $this->assertSame(1, Kit::count());
        $this->assertSame(2, Quotation::count());
    }
}
