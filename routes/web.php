<?php

use App\Http\Controllers\AfterSalesController;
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
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StaffController;
use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? to_route('dashboard') : view('auth.login'))->name('home');
Route::get('business-logos/{logo}', [BusinessSettingsController::class, 'logo'])->name('business.logo');
Route::middleware('guest')->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::resource('customers', CustomerController::class)->except('destroy');
    Route::post('invoices/{invoice}/customer', [CustomerController::class, 'fromInvoice'])->name('customers.from-invoice');
    Route::post('quotes/{quote}/customer', [CustomerController::class, 'fromQuotation'])->name('customers.from-quote');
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
    Route::resource('quotes', QuotationController::class)->only('index', 'create', 'store', 'show');
    Route::post('quotes/{quote}/accept', [QuotationController::class, 'accept'])->name('quotes.accept');
    Route::post('quotes/{quote}/invoice', [QuotationController::class, 'convert'])->name('quotes.convert');
    Route::get('service', [AfterSalesController::class, 'index'])->name('service.index');
    Route::post('service/units/{sale}/claims', [AfterSalesController::class, 'claim'])->name('service.claim');
    Route::get('service/claims/{claim}', [AfterSalesController::class, 'show'])->name('service.show');
    Route::get('invoices/{invoice}/items/{line}/return', [AfterSalesController::class, 'form'])->name('service.form')->scopeBindings();
    Route::get('service/returns/{return}', [AfterSalesController::class, 'document'])->name('service.document');
    Route::middleware('can:manage,'.BusinessSetting::class)->group(function () {
        Route::get('settings/business', [BusinessSettingsController::class, 'edit'])->name('settings.business');
        Route::put('settings/business', [BusinessSettingsController::class, 'update'])->name('settings.business.update');
    });
    Route::resource('staff', StaffController::class)->except('show', 'destroy')
        ->middlewareFor(['index'], 'can:viewAny,'.User::class)
        ->middlewareFor(['create', 'store'], 'can:create,'.User::class)
        ->middlewareFor(['edit', 'update'], 'can:update,staff');
    Route::get('account/password', [PasswordController::class, 'edit'])->name('account.password');
    Route::put('account/password', [PasswordController::class, 'update'])->name('account.password.update');
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::resource('inventory', InventoryController::class)->except('destroy')->parameters(['inventory' => 'product'])
        ->middlewareFor(['create', 'store'], 'can:create,'.Product::class)
        ->middlewareFor(['edit', 'update'], 'can:update,product');
    Route::get('inventory/{product}/price-tags', PriceTagController::class)->name('inventory.price-tags');
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::view('invoices/create', 'invoices.create')->name('invoices.create');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('payments.store');
});
