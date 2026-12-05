<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\CustomerPhone;
use App\Support\SalesProfit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $invoices = Invoice::withSum('payments', 'amount_minor')->when($query !== '', function ($builder) use ($query) {
            $builder->where('customer', 'like', "%$query%");
            if (preg_match('/^\+?[\d ()\-.]+$/D', $query)) {
                $builder->orWhere('customer_phone', CustomerPhone::digits($query));
            }
            $builder->orWhereHas('lines.serials', fn ($serials) => $serials->where('number', $query))
                ->orWhereHas('returns.legacySerial', fn ($serials) => $serials->where('number', $query));
            if (preg_match('/^(?:INV-)?(\d+)$/i', $query, $matches)) {
                $builder->orWhere('id', (int) $matches[1]);
            }
        })->latest('id')->paginate(20)->withQueryString();

        return view('invoices.index', compact('invoices', 'query'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['lines.serials', 'lines.product', 'payments' => fn ($query) => $query->latest('id')]);

        return view('invoices.show', [
            'invoice' => $invoice,
            'returns' => $invoice->returns()->with('line', 'original.serial', 'legacySerial', 'replacement')->latest('id')->get(),
            'profit' => Gate::allows('viewProfit', Invoice::class)
                ? SalesProfit::forLines($invoice->lines()->getQuery(), $invoice->returns()->getQuery()) : null,
        ]);
    }
}
