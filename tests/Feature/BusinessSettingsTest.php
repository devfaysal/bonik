<?php

namespace Tests\Feature;

use App\Livewire\InvoiceEditor;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_first_request_initializes_the_workspace_from_schema_defaults(): void
    {
        $this->assertDatabaseCount('business_settings', 0);

        $this->get(route('login'))->assertOk()->assertSee('Sign in to Bonik');
        $this->get(route('login'))->assertOk();

        $this->assertDatabaseCount('business_settings', 1);
        $this->assertDatabaseHas('business_settings', [
            'id' => 1, 'name' => 'Bonik', 'currency' => 'BDT', 'timezone' => 'Asia/Dhaka', 'locale' => 'en',
        ]);
    }

    public function test_operator_can_manage_profile_and_logo_in_the_database(): void
    {
        $url = route('settings.business');
        $this->get($url)->assertRedirect(route('login'));
        $this->put($url, $this->profile())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertOk()->assertSee('Business address')->assertSee('Business logo');

        $file = UploadedFile::fake()->image('brand.png', 24, 24);
        $this->put($url, $this->profile() + ['logo' => $file])->assertRedirect($url)->assertSessionHasNoErrors();
        $business = BusinessSetting::sole();
        $this->assertSame('USD', $business->currency);
        $imageUrl = route('business.logo', $business->logo_id);
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($file->get());
        $this->get($url)->assertSee('22 Market Road')->assertSee('shop@example.test')->assertSee($imageUrl);
        $this->get(route('inventory.create'))->assertSee('Selling price (USD)');

        $this->put($url, $this->profile() + ['remove_logo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($business->fresh()->logo_id);
        $this->get($imageUrl)->assertNotFound();
    }

    public function test_historical_invoice_contacts_logo_and_currency_survive_settings_changes(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 8, 'price_minor' => 1200, 'unit_cost_minor' => 500]);
        $this->put(route('settings.business.update'), $this->profile() + ['logo' => UploadedFile::fake()->image('old.png')])
            ->assertSessionHasNoErrors();
        $invoice = $this->issue($product, 2);
        $imageUrl = route('business.logo', $invoice->seller_logo_id);

        $this->put(route('settings.business.update'), array_merge($this->profile(), [
            'name' => 'New business', 'currency' => 'eur', 'address' => 'New address', 'remove_logo' => 1,
        ]))->assertSessionHasNoErrors();
        $this->issue($product, 1);
        $this->post(route('payments.store', $invoice), [
            'amount' => '10', 'method' => 'Cash', 'submission_id' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();

        $this->get($imageUrl)->assertOk();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Issued by Market Store')
            ->assertSee('22 Market Road')->assertSee('shop@example.test')->assertSee('555 0100')
            ->assertSee($imageUrl)->assertSee('Amount (USD)')->assertSee('USD 14.00')->assertDontSee('New address');
        $this->get(route('invoices.index'))->assertSee('USD 24.00')->assertSee('EUR 12.00');
        $this->get(route('payments.index'))->assertSee('USD 10.00');
        $this->get(route('dashboard'))->assertOk()->assertSee('EUR 12.00')->assertSee('EUR 7.00')->assertDontSee('USD 24.00');
        $this->get(route('dashboard', ['currency' => 'USD']))->assertOk()->assertSee('USD 24.00')->assertSee('USD 10.00')->assertSee('USD 14.00')->assertDontSee('EUR 12.00');
    }

    public function test_invalid_settings_leave_the_previous_profile_intact(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put(route('settings.business.update'), [
            'name' => '', 'timezone' => 'other', 'currency' => '12A', 'email' => 'invalid',
            'logo' => UploadedFile::fake()->createWithContent('logo.png', 'plain text'),
        ])->assertSessionHasErrors(['name', 'timezone', 'currency', 'email', 'logo']);
        $this->assertSame('Bonik', BusinessSetting::sole()->name);
        $this->assertDatabaseCount('business_logos', 0);
    }

    public function test_stale_invoice_draft_cannot_post_in_a_new_currency(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['stock' => 2]);
        $draft = Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => 1]]);
        $this->put(route('settings.business.update'), $this->profile())->assertSessionHasNoErrors();
        $draft->call('save')->assertHasErrors('lines');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_report_uses_the_business_local_month_boundary(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 02:00', 'Asia/Dhaka'));
        $this->actingAs(User::factory()->create());
        $this->put(route('settings.business.update'), $this->profile())->assertSessionHasNoErrors();
        $product = Product::factory()->create(['stock' => 2, 'price_minor' => 875]);
        $invoice = $this->issue($product, 1);
        $this->get(route('dashboard'))->assertSee('November 2026')->assertSeeInOrder(['Sales this month', 'USD 8.75']);
        $this->get(route('invoices.show', $invoice))->assertSee('30 November 2026');
        $this->travelTo(Carbon::parse('2026-12-01 13:00', 'Asia/Dhaka'));
        $this->get(route('dashboard'))->assertSee('December 2026')->assertSeeInOrder(['Sales this month', 'USD 0.00']);
    }

    public function test_workspace_language_applies_to_documents_and_guest_pages(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('<html lang="en">', false);
        $this->actingAs(User::factory()->create());
        $settings = route('settings.business.update');
        $this->put($settings, $this->profile() + ['locale' => 'bn'])->assertSessionHasNoErrors();
        $this->get(route('settings.business'))->assertOk()->assertSee('<html lang="bn">', false)->assertSee('কর্মক্ষেত্রের ভাষা');
        $this->get(route('invoices.create'))->assertOk()->assertSee('<html lang="bn">', false);
        $this->put($settings, $this->profile() + ['locale' => 'invalid'])->assertSessionHasErrors('locale');
        $this->put($settings, $this->profile())->assertSessionHasNoErrors();
        $this->post(route('logout'));
        $this->get(route('login'))->assertOk()->assertSee('পাসওয়ার্ড')->assertSee('<html lang="bn">', false);
        $this->actingAs(User::factory()->create());
        $this->put($settings, $this->profile() + ['locale' => 'en'])->assertSessionHasNoErrors();
        $this->get(route('settings.business'))->assertSee('Workspace language')->assertSee('<html lang="en">', false);
    }

    public function test_bangla_sales_show_localized_labels_errors_and_payment_methods(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put(route('settings.business.update'), $this->profile() + ['locale' => 'bn'])
            ->assertSessionHasNoErrors();
        $product = Product::factory()->create(['name' => 'Studio Monitor', 'stock' => 2, 'price_minor' => 1200]);
        $this->get(route('invoices.create'))->assertOk()->assertSeeText('নতুন চালান')->assertSeeText('চালানের পণ্য');
        $this->get(route('inventory.price-tags', $product))->assertOk()->assertSeeText('মূল্য ট্যাগ')
            ->assertSeeText('Studio Monitor');
        $this->post(route('inventory.store'), [])->assertSessionHasErrors(['name' => 'নাম দিন।']);
        Livewire::test(InvoiceEditor::class)
            ->set('lines', [['product_id' => $product->id, 'quantity' => 3]])->call('save')
            ->assertSee('এই পণ্যের পর্যাপ্ত মজুত নেই।');

        $invoice = $this->issue($product, 1);
        $this->post(route('payments.store', $invoice), [
            'amount' => '5', 'method' => 'Cash', 'submission_id' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSeeText('সাধারণ ক্রেতা')
            ->assertSeeText('আংশিক পরিশোধিত')->assertSeeText('নগদ')->assertSeeText('Studio Monitor');
        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'method' => 'Cash']);

        $this->put(route('settings.business.update'), $this->profile() + ['locale' => 'en'])
            ->assertSessionHasNoErrors();
        $this->get(route('invoices.show', $invoice))->assertSeeText('Walk-in customer')
            ->assertSeeText('Part paid')->assertSeeText('Cash');
    }

    private function profile(): array
    {
        return ['name' => 'Market Store', 'address' => '22 Market Road', 'phone' => '555 0100',
            'email' => 'shop@example.test', 'currency' => 'usd', 'timezone' => 'America/New_York'];
    }

    private function issue(Product $product, int $quantity): Invoice
    {
        Livewire::test(InvoiceEditor::class)->set('lines', [['product_id' => $product->id, 'quantity' => $quantity]])
            ->call('save')->assertHasNoErrors();

        return Invoice::latest('id')->firstOrFail();
    }
}
