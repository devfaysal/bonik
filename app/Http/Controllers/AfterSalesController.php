<?php

namespace App\Http\Controllers;

use App\Actions\PostSaleReturn;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Models\SerialSale;
use App\Models\WarrantyClaim;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AfterSalesController extends Controller
{
    public function index(): View
    {
        return view('service.index', [
            'claims' => WarrantyClaim::with('sale.serial', 'sale.line.invoice')->latest('id')->paginate(20, pageName: 'claims_page')->withQueryString(),
            'inspections' => SaleReturn::with('original.serial', 'legacySerial', 'line')->where('condition', 'inspection')->whereNull('released_at')->latest('id')->paginate(20, pageName: 'returns_page')->withQueryString(),
        ]);
    }

    public function claim(Request $request, SerialSale $sale): RedirectResponse
    {
        $data = $request->validate(['issue' => 'required|string|max:1000', 'submission_id' => 'required|uuid']);
        $claim = DB::transaction(function () use ($sale, $data, $request) {
            $sale = SerialSale::lockForUpdate()->findOrFail($sale->id);
            if ($prior = WarrantyClaim::where('serial_sale_id', $sale->id)->where('submission_id', $data['submission_id'])->first()) {
                return $prior;
            }
            if ($sale->returned_at || WarrantyClaim::where('serial_sale_id', $sale->id)->where('status', '!=', 'Closed')->exists()) {
                throw ValidationException::withMessages(['issue' => __('This unit was returned or already has an open claim.')]);
            }

            return WarrantyClaim::create([
                'serial_sale_id' => $sale->id,
                'issue' => $data['issue'],
                'user_id' => $request->user()->id,
                'submission_id' => $data['submission_id'],
                'status' => 'At shop',
            ]);
        }, attempts: 3);

        return to_route('service.show', $claim);
    }

    public function show(WarrantyClaim $claim): View
    {
        return view('service.show', [
            'claim' => $claim->load('sale.serial.purchaseLine.purchase.supplier', 'sale.line.invoice'),
            'updates' => DB::table('claim_updates')->where('warranty_claim_id', $claim->id)->orderByDesc('id')->get(),
        ]);
    }

    public function update(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(WarrantyClaim::STATUSES)],
            'note' => 'required|string|max:1000',
            'customer_contacted' => 'sometimes|boolean',
            'submission_id' => 'required|uuid',
        ]);
        DB::transaction(function () use ($request, $data, $claim) {
            $claim = WarrantyClaim::lockForUpdate()->findOrFail($claim->id);
            if (DB::table('claim_updates')->where('warranty_claim_id', $claim->id)->where('submission_id', $data['submission_id'])->exists()) {
                return;
            }
            if ($claim->status === 'Closed') {
                throw ValidationException::withMessages(['status' => __('This claim is closed.')]);
            }
            DB::table('claim_updates')->insert([
                'warranty_claim_id' => $claim->id,
                'user_id' => $request->user()->id,
                'submission_id' => $data['submission_id'],
                'status' => $data['status'],
                'note' => $data['note'],
                'customer_contacted' => $request->boolean('customer_contacted'),
                'created_at' => now(),
            ]);
            $claim->update(['status' => $data['status']]);

            activity('service')
                ->performedOn($claim)
                ->event('claim_updated')
                ->withProperties([
                    'status' => $data['status'],
                    'note' => $data['note'],
                    'customer_contacted' => $request->boolean('customer_contacted'),
                ])
                ->log('Warranty claim updated');
        }, attempts: 3);

        return back()->with('status', __('Claim updated.'));
    }

    public function form(Request $request, Invoice $invoice, InvoiceLine $line): View
    {
        abort_unless(
            $request->user()->can('create', WarrantyClaim::class) || $request->user()->can('create', SaleReturn::class),
            403,
        );

        return view('service.return', [
            'invoice' => $invoice,
            'line' => $line->load(['sales.serial.purchaseLine.purchase.supplier']),
            'product' => Product::findOrFail($line->product_id),
        ]);
    }

    public function store(Request $request, Invoice $invoice, InvoiceLine $line, PostSaleReturn $post): RedirectResponse
    {
        $data = $request->validate([
            'kind' => 'required|in:credit,exchange',
            'condition' => 'required|in:resellable,inspection',
            'quantity' => 'required|integer|between:1,9999',
            'serial' => 'nullable|string|max:100',
            'replacement' => 'nullable|string|max:100',
            'reason' => 'required|string|max:255',
            'refund_method' => ['nullable', Rule::in(Payment::METHODS)],
            'submission_id' => 'required|uuid',
        ]);
        $post->handle($request->user(), $invoice, $line, $data);

        return to_route('invoices.show', $invoice)->with('status', __('Return posted.'));
    }

    public function document(SaleReturn $return): View
    {
        return view('service.document', ['record' => $return->load('invoice', 'line', 'original.serial', 'legacySerial', 'replacement')]);
    }

    public function release(Request $request, SaleReturn $return, PostSaleReturn $post): RedirectResponse
    {
        $post->release($request->user(), $return);

        return back()->with('status', __('Inspected stock released for sale.'));
    }
}
