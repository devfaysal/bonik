<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Support\SalesProfit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BusinessSetting $business): View
    {
        $currencies = Invoice::distinct()->pluck('currency')->push($business->currency)->unique()->sort()->values();
        $currency = $request->validate(['currency' => ['sometimes', 'string', Rule::in($currencies->all())]])['currency'] ?? $business->currency;
        $month = now($business->timezone)->startOfMonth();
        $start = $month->copy()->setTimezone(config('app.timezone'));
        $end = $month->copy()->addMonth()->setTimezone(config('app.timezone'));
        $invoices = Invoice::where('currency', $currency);
        $payments = Payment::whereIn('invoice_id', (clone $invoices)->select('id'));
        $invoicesThisMonth = (clone $invoices)->where('created_at', '>=', $start)->where('created_at', '<', $end);

        $returns = SaleReturn::whereIn('invoice_id', (clone $invoices)->select('id'))->where('created_at', '>=', $start)->where('created_at', '<', $end);

        return view('dashboard', [
            'month' => $month,
            'currencies' => $currencies,
            'currency' => $currency,
            'sales' => $invoicesThisMonth->sum('total_minor') - (clone $returns)->sum('credit_minor'),
            'profit' => Gate::allows('viewProfit', Invoice::class)
                ? SalesProfit::forLines(InvoiceLine::whereIn('invoice_id', $invoicesThisMonth->select('id')), clone $returns) : null,
            'received' => (clone $payments)->where('created_at', '>=', $start)->where('created_at', '<', $end)->sum('amount_minor') - (clone $returns)->sum('refund_minor'),
            'outstanding' => $invoices->sum('total_minor') - $invoices->sum('credited_minor') - $payments->sum('amount_minor') + $invoices->sum('refunded_minor'),
            'invoices' => $invoices->withSum('payments', 'amount_minor')->latest('id')->limit(6)->get(),
            'lowStock' => Product::where('is_service', false)->whereColumn('stock', '<=', 'reorder_level')->orderBy('stock')->orderBy('name')->limit(5)->get(),
        ]);
    }
}
