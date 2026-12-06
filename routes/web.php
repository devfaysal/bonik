<?php

use App\Http\Controllers\AfterSalesController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BusinessSettingsController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PriceTagController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StaffController;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\WarrantyClaim;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

Route::get('/', [SessionController::class, 'home'])->name('home');
Route::get('business-logos/{logo}', [BusinessSettingsController::class, 'logo'])->name('business.logo');
Route::middleware('guest')->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::resource('customers', CustomerController::class)->except('destroy')
        ->middlewareFor(['index'], 'can:viewAny,'.Customer::class)
        ->middlewareFor(['show'], 'can:view,customer')
        ->middlewareFor(['create', 'store'], 'can:create,'.Customer::class)
        ->middlewareFor(['edit', 'update'], 'can:update,customer');
    Route::post('invoices/{invoice}/customer', [CustomerController::class, 'fromInvoice'])->name('customers.from-invoice')->middleware(['can:view,invoice', 'can:create,'.Customer::class]);
    Route::post('quotes/{quote}/customer', [CustomerController::class, 'fromQuotation'])->name('customers.from-quote')->middleware(['can:view,quote', 'can:create,'.Customer::class]);
    Route::resource('purchases', PurchaseController::class)->only('index', 'create', 'store', 'show')
        ->middlewareFor(['index'], 'can:viewAny,'.Purchase::class)
        ->middlewareFor(['show'], 'can:view,purchase')
        ->middlewareFor(['create', 'store'], 'can:create,'.Purchase::class);
    Route::post('purchases/{purchase}/bill', [PurchaseController::class, 'bill'])->name('purchases.bill')->middleware('can:bill,purchase');
    Route::post('purchases/{purchase}/payments', [PurchaseController::class, 'pay'])->name('purchases.pay')->middleware('can:pay,purchase');
    Route::post('invoices/{invoice}/items/{line}/return', [AfterSalesController::class, 'store'])->name('service.return')->scopeBindings()->middleware('can:create,'.SaleReturn::class);
    Route::post('service/returns/{return}/release', [AfterSalesController::class, 'release'])->name('service.release')->middleware('can:release,return');
    Route::post('service/claims/{claim}', [AfterSalesController::class, 'update'])->name('service.update')->middleware('can:update,claim');
    Route::post('inventory/{product}/stock', [InventoryController::class, 'adjust'])->name('inventory.adjust')->middleware('can:adjustStock,product');
    Route::resource('quotes', QuotationController::class)->only('index', 'create', 'store', 'show')
        ->middlewareFor(['index'], 'can:viewAny,'.Quotation::class)
        ->middlewareFor(['show'], 'can:view,quote')
        ->middlewareFor(['create', 'store'], 'can:create,'.Quotation::class);
    Route::post('quotes/{quote}/accept', [QuotationController::class, 'accept'])->name('quotes.accept')->middleware('can:accept,quote');
    Route::post('quotes/{quote}/invoice', [QuotationController::class, 'convert'])->name('quotes.convert')->middleware('can:convert,quote');
    Route::get('service', [AfterSalesController::class, 'index'])->name('service.index')->middleware('can:viewAny,'.WarrantyClaim::class);
    Route::post('service/units/{sale}/claims', [AfterSalesController::class, 'claim'])->name('service.claim')->middleware('can:create,'.WarrantyClaim::class);
    Route::get('service/claims/{claim}', [AfterSalesController::class, 'show'])->name('service.show')->middleware('can:view,claim');
    Route::get('invoices/{invoice}/items/{line}/return', [AfterSalesController::class, 'form'])->name('service.form')->scopeBindings();
    Route::get('service/returns/{return}', [AfterSalesController::class, 'document'])->name('service.document')->middleware('can:view,return');
    Route::middleware('can:manage,'.BusinessSetting::class)->group(function () {
        Route::get('settings/business', [BusinessSettingsController::class, 'edit'])->name('settings.business');
        Route::put('settings/business', [BusinessSettingsController::class, 'update'])->name('settings.business.update');
    });
    Route::resource('staff', StaffController::class)->except('show', 'destroy')
        ->middlewareFor(['index'], 'can:viewAny,'.User::class)
        ->middlewareFor(['create', 'store'], 'can:create,'.User::class)
        ->middlewareFor(['edit', 'update'], 'can:update,staff');
    Route::resource('roles', RoleController::class)->except('show')
        ->middlewareFor(['index'], 'can:viewAny,'.Role::class)
        ->middlewareFor(['create', 'store'], 'can:create,'.Role::class)
        ->middlewareFor(['edit', 'update'], 'can:update,role')
        ->middlewareFor(['destroy'], 'can:delete,role');
    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index')->middleware('can:viewAny,'.Activity::class);
    Route::get('account/password', [PasswordController::class, 'edit'])->name('account.password');
    Route::put('account/password', [PasswordController::class, 'update'])->name('account.password.update');
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::resource('inventory', InventoryController::class)->except('destroy')->parameters(['inventory' => 'product'])
        ->middlewareFor(['index'], 'can:viewAny,'.Product::class)
        ->middlewareFor(['show'], 'can:view,product')
        ->middlewareFor(['create', 'store'], 'can:create,'.Product::class)
        ->middlewareFor(['edit', 'update'], 'can:update,product');
    Route::get('inventory/{product}/price-tags', PriceTagController::class)->name('inventory.price-tags')->middleware('can:view,product');
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index')->middleware('can:viewAny,'.Invoice::class);
    Route::view('invoices/create', 'invoices.create')->name('invoices.create')->middleware('can:create,'.Invoice::class);
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show')->middleware('can:view,invoice');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index')->middleware('can:viewAny,'.Payment::class);
    Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store')->middleware('can:create,'.Payment::class);
});
