<?php

namespace Database\Seeders;

use App\Actions\IssueInvoice;
use App\Actions\PostSaleReturn;
use App\Actions\ReceivePurchase;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Kit;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\SerialSale;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Support\AccessControl;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $business = BusinessSetting::workspace();
        $business->update([
            'name' => 'TechLine Electronics',
            'address' => 'Level 4, Multiplan Center, New Elephant Road, Dhaka 1205',
            'email' => 'sales@techline.example',
            'phone' => '+880 1711-000111',
            'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka',
            'locale' => 'en',
        ]);

        $admin = $this->createStaff('Tariqul Islam', 'admin@bonik.test', 'administrator');
        $manager = $this->createStaff('Nusrat Jahan', 'manager@bonik.test', 'manager');
        $cashier = $this->createStaff('Rafiqul Hasan', 'cashier@bonik.test', 'cashier');

        if (Product::exists()) {
            return;
        }

        $macbook = Product::create([
            'sku' => 'APP-MBA-M3-512',
            'name' => 'MacBook Air 13" M3 16GB/512GB',
            'supplier_barcode' => '195949112233',
            'price_minor' => 16500000,
            'unit_cost_minor' => 14800000,
            'reorder_level' => 2,
            'tracks_serials' => true,
            'warranty_months' => 24,
        ]);

        $xps = Product::create([
            'sku' => 'DEL-XPS13-9340',
            'name' => 'Dell XPS 13 9340 Core Ultra 7',
            'supplier_barcode' => '884116445566',
            'price_minor' => 18200000,
            'unit_cost_minor' => 16400000,
            'reorder_level' => 2,
            'tracks_serials' => true,
            'warranty_months' => 24,
        ]);

        $monitor = Product::create([
            'sku' => 'SAM-G5-27QHD',
            'name' => 'Samsung 27" Odyssey G5 QHD Monitor',
            'supplier_barcode' => '880609477889',
            'price_minor' => 3850000,
            'unit_cost_minor' => 3250000,
            'reorder_level' => 3,
            'tracks_serials' => true,
            'warranty_months' => 36,
        ]);

        $headphones = Product::create([
            'sku' => 'SNY-XM5-BLK',
            'name' => 'Sony WH-1000XM5 Wireless Headphones',
            'supplier_barcode' => '454873613256',
            'price_minor' => 3600000,
            'unit_cost_minor' => 2950000,
            'reorder_level' => 4,
            'tracks_serials' => true,
            'warranty_months' => 12,
        ]);

        $ssd = Product::create([
            'sku' => 'SAM-990PRO-1TB',
            'name' => 'Samsung 990 PRO 1TB NVMe SSD',
            'supplier_barcode' => '880609421495',
            'price_minor' => 1450000,
            'unit_cost_minor' => 1180000,
            'reorder_level' => 5,
            'tracks_serials' => true,
            'warranty_months' => 60,
        ]);

        $mouse = Product::create([
            'sku' => 'LOG-MXM3S-GRY',
            'name' => 'Logitech MX Master 3S Wireless Mouse',
            'supplier_barcode' => '097855173829',
            'price_minor' => 1250000,
            'unit_cost_minor' => 980000,
            'reorder_level' => 5,
            'warranty_months' => 12,
        ]);

        $keyboard = Product::create([
            'sku' => 'KEY-K2PRO-RGB',
            'name' => 'Keychron K2 Pro Mechanical Keyboard',
            'supplier_barcode' => '489524883210',
            'price_minor' => 1180000,
            'unit_cost_minor' => 920000,
            'reorder_level' => 4,
            'warranty_months' => 12,
        ]);

        $powerBank = Product::create([
            'sku' => 'ANK-737-140W',
            'name' => 'Anker 737 140W Power Bank 24000mAh',
            'supplier_barcode' => '194644104917',
            'price_minor' => 1350000,
            'unit_cost_minor' => 1050000,
            'reorder_level' => 4,
            'warranty_months' => 18,
        ]);

        $usbHub = Product::create([
            'sku' => 'UGR-HUB-7IN1',
            'name' => 'UGREEN Revodok Pro 7-in-1 USB-C Hub',
            'supplier_barcode' => '695730389912',
            'price_minor' => 480000,
            'unit_cost_minor' => 340000,
            'reorder_level' => 5,
            'warranty_months' => 12,
        ]);

        $osSetup = Product::create([
            'sku' => 'SRV-OS-SETUP',
            'name' => 'Laptop OS & Software Setup',
            'price_minor' => 150000,
            'unit_cost_minor' => 0,
            'reorder_level' => 0,
            'is_service' => true,
        ]);

        Product::create([
            'sku' => 'SRV-DIAG-CLN',
            'name' => 'Hardware Diagnostics & Thermal Cleaning',
            'price_minor' => 200000,
            'unit_cost_minor' => 0,
            'reorder_level' => 0,
            'is_service' => true,
        ]);

        $receive = app(ReceivePurchase::class);

        $applePurchase = $receive->handle($manager, [
            'supplier' => 'Global Brand Distribution Ltd.',
            'reference' => 'PO-2026-101',
            'currency' => 'BDT',
            'submission_id' => (string) Str::uuid(),
            'lines' => [
                [
                    'product_id' => $macbook->id,
                    'quantity' => 4,
                    'cost' => '148000.00',
                    'supplier_warranty_until' => now()->addMonths(24)->toDateString(),
                    'serial_numbers' => "MBA-M3-00101\nMBA-M3-00102\nMBA-M3-00103\nMBA-M3-00104",
                ],
                [
                    'product_id' => $xps->id,
                    'quantity' => 3,
                    'cost' => '164000.00',
                    'supplier_warranty_until' => now()->addMonths(24)->toDateString(),
                    'serial_numbers' => "XPS-9340-00201\nXPS-9340-00202\nXPS-9340-00203",
                ],
            ],
        ]);
        $this->billAndPayPurchase($applePurchase, $admin, 'BILL-GBD-881', $applePurchase->total_minor, 'Bank transfer');

        $smartPurchase = $receive->handle($manager, [
            'supplier' => 'Smart Technologies (BD) Ltd.',
            'reference' => 'PO-2026-102',
            'currency' => 'BDT',
            'submission_id' => (string) Str::uuid(),
            'lines' => [
                [
                    'product_id' => $monitor->id,
                    'quantity' => 5,
                    'cost' => '32500.00',
                    'supplier_warranty_until' => now()->addMonths(36)->toDateString(),
                    'serial_numbers' => "SAM-G5-00301\nSAM-G5-00302\nSAM-G5-00303\nSAM-G5-00304\nSAM-G5-00305",
                ],
                [
                    'product_id' => $ssd->id,
                    'quantity' => 6,
                    'cost' => '11800.00',
                    'supplier_warranty_until' => now()->addMonths(60)->toDateString(),
                    'serial_numbers' => "S990P-00401\nS990P-00402\nS990P-00403\nS990P-00404\nS990P-00405\nS990P-00406",
                ],
                [
                    'product_id' => $mouse->id,
                    'quantity' => 12,
                    'cost' => '9800.00',
                ],
                [
                    'product_id' => $keyboard->id,
                    'quantity' => 10,
                    'cost' => '9200.00',
                ],
            ],
        ]);
        $this->billAndPayPurchase($smartPurchase, $admin, 'BILL-SMT-449', 25000000, 'Bank transfer');

        $receive->handle($manager, [
            'supplier' => 'Starline Gadgets Wholesale',
            'reference' => 'PO-2026-103',
            'currency' => 'BDT',
            'submission_id' => (string) Str::uuid(),
            'lines' => [
                [
                    'product_id' => $headphones->id,
                    'quantity' => 5,
                    'cost' => '29500.00',
                    'supplier_warranty_until' => now()->addMonths(12)->toDateString(),
                    'serial_numbers' => "SNY-XM5-00501\nSNY-XM5-00502\nSNY-XM5-00503\nSNY-XM5-00504\nSNY-XM5-00505",
                ],
                [
                    'product_id' => $powerBank->id,
                    'quantity' => 8,
                    'cost' => '10500.00',
                ],
                [
                    'product_id' => $usbHub->id,
                    'quantity' => 3,
                    'cost' => '3400.00',
                ],
            ],
        ]);

        $mahmudul = Customer::create(['name' => 'Mahmudul Hasan', 'phone' => '01711234567']);
        $farhana = Customer::create(['name' => 'Farhana Akter', 'phone' => '01819876543']);
        $apex = Customer::create(['name' => 'Apex Creative Studio', 'phone' => '01912345678']);
        Customer::create(['name' => 'Tanvir Ahmed', 'phone' => '01611223344']);

        $issue = app(IssueInvoice::class);

        $paidInvoice = $issue->handle(
            $cashier,
            $mahmudul->name,
            [
                ['product_id' => $macbook->id, 'quantity' => 1, 'serial_numbers' => 'MBA-M3-00101'],
                ['product_id' => $mouse->id, 'quantity' => 1],
                ['product_id' => $osSetup->id, 'quantity' => 1],
            ],
            (string) Str::uuid(),
            'BDT',
            $mahmudul->phone,
            customerId: $mahmudul->id,
        );
        $paidInvoice->payments()->create([
            'user_id' => $cashier->id,
            'submission_id' => (string) Str::uuid(),
            'amount_minor' => $paidInvoice->total_minor,
            'method' => 'Card',
            'reference' => 'TXN-88421',
        ]);

        $partPaidInvoice = $issue->handle(
            $cashier,
            $apex->name,
            [
                ['product_id' => $monitor->id, 'quantity' => 2, 'serial_numbers' => "SAM-G5-00301\nSAM-G5-00302"],
                ['product_id' => $keyboard->id, 'quantity' => 2],
            ],
            (string) Str::uuid(),
            'BDT',
            $apex->phone,
            customerId: $apex->id,
        );
        $partPaidInvoice->payments()->create([
            'user_id' => $cashier->id,
            'submission_id' => (string) Str::uuid(),
            'amount_minor' => 5000000,
            'method' => 'Bank transfer',
            'reference' => 'NPSB-20914',
        ]);

        $unpaidInvoice = $issue->handle(
            $manager,
            $farhana->name,
            [
                ['product_id' => $xps->id, 'quantity' => 1, 'serial_numbers' => 'XPS-9340-00201'],
                ['product_id' => $usbHub->id, 'quantity' => 1],
            ],
            (string) Str::uuid(),
            'BDT',
            $farhana->phone,
            customerId: $farhana->id,
        );

        $walkInInvoice = $issue->handle(
            $cashier,
            Customer::WALK_IN,
            [
                ['product_id' => $headphones->id, 'quantity' => 1, 'serial_numbers' => 'SNY-XM5-00501'],
                ['product_id' => $powerBank->id, 'quantity' => 1],
            ],
            (string) Str::uuid(),
            'BDT',
        );
        $walkInInvoice->payments()->create([
            'user_id' => $cashier->id,
            'submission_id' => (string) Str::uuid(),
            'amount_minor' => $walkInInvoice->total_minor,
            'method' => 'Cash',
        ]);

        $monitorLine = $partPaidInvoice->lines()->where('product_id', $monitor->id)->firstOrFail();
        app(PostSaleReturn::class)->handle($manager, $partPaidInvoice, $monitorLine, [
            'kind' => 'credit',
            'condition' => 'inspection',
            'quantity' => 1,
            'serial' => 'SAM-G5-00302',
            'reason' => 'Dead pixel noticed on unboxing',
            'refund_method' => 'Cash',
            'submission_id' => (string) Str::uuid(),
        ]);

        $xpsSale = SerialSale::whereHas('serial', fn ($q) => $q->where('number', 'XPS-9340-00201'))->firstOrFail();
        $claim = WarrantyClaim::create([
            'serial_sale_id' => $xpsSale->id,
            'submission_id' => (string) Str::uuid(),
            'user_id' => $cashier->id,
            'issue' => 'USB-C charging port intermittent on left side',
            'status' => 'With supplier',
        ]);
        DB::table('claim_updates')->insert([
            'warranty_claim_id' => $claim->id,
            'user_id' => $manager->id,
            'submission_id' => (string) Str::uuid(),
            'status' => 'With supplier',
            'note' => 'Forwarded to Global Brand Distribution service desk under warranty.',
            'customer_contacted' => true,
            'created_at' => now(),
        ]);

        Kit::create([
            'name' => 'Creator Workstation Bundle',
            'lines' => [
                ['product_id' => $xps->id, 'quantity' => 1],
                ['product_id' => $monitor->id, 'quantity' => 1],
                ['product_id' => $mouse->id, 'quantity' => 1],
            ],
        ]);

        Quotation::create([
            'submission_id' => (string) Str::uuid(),
            'user_id' => $manager->id,
            'customer_id' => $apex->id,
            'customer' => $apex->name,
            'customer_phone' => $apex->phone,
            'site' => 'Banani Studio Floor 3',
            'valid_until' => now()->addDays(14)->toDateString(),
            'currency' => 'BDT',
            'total_minor' => 30600000,
            'lines' => [
                ['product_id' => $macbook->id, 'name' => $macbook->name, 'sku' => $macbook->sku, 'quantity' => 1, 'price' => 16200000],
                ['product_id' => $ssd->id, 'name' => $ssd->name, 'sku' => $ssd->sku, 'quantity' => 2, 'price' => 1400000],
                ['product_id' => $headphones->id, 'name' => $headphones->name, 'sku' => $headphones->sku, 'quantity' => 1, 'price' => 3600000],
            ],
            'seller_details' => $business->only(['name', 'address', 'phone', 'email']),
        ]);

        $acceptedQuote = Quotation::create([
            'submission_id' => (string) Str::uuid(),
            'user_id' => $cashier->id,
            'customer_id' => $mahmudul->id,
            'customer' => $mahmudul->name,
            'customer_phone' => $mahmudul->phone,
            'site' => null,
            'valid_until' => now()->addDays(7)->toDateString(),
            'currency' => 'BDT',
            'total_minor' => 2430000,
            'lines' => [
                ['product_id' => $mouse->id, 'name' => $mouse->name, 'sku' => $mouse->sku, 'quantity' => 1, 'price' => 1250000],
                ['product_id' => $keyboard->id, 'name' => $keyboard->name, 'sku' => $keyboard->sku, 'quantity' => 1, 'price' => 1180000],
            ],
            'seller_details' => $business->only(['name', 'address', 'phone', 'email']),
        ]);
        $acceptedQuote->accepted_at = now();
        $acceptedQuote->accepted_by = $manager->id;
        $acceptedQuote->save();
    }

    private function createStaff(string $name, string $email, string $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make('password12345'), 'is_active' => true]
        );
        $user->syncRoles([AccessControl::ensureRoleExists($role)]);

        return $user;
    }

    private function billAndPayPurchase(Purchase $purchase, User $operator, string $billNumber, int $paidMinor, string $method): void
    {
        $purchase->bill_number = $billNumber;
        $purchase->billed_at = now();
        $purchase->billed_by = $operator->id;
        $purchase->paid_minor = $paidMinor;
        $purchase->save();

        DB::table('supplier_payments')->insert([
            'purchase_id' => $purchase->id,
            'user_id' => $operator->id,
            'submission_id' => (string) Str::uuid(),
            'amount_minor' => $paidMinor,
            'method' => $method,
            'reference' => 'SP-'.$purchase->id,
            'created_at' => now(),
        ]);
    }
}
