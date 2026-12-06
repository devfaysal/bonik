<?php

namespace App\Http\Controllers;

use App\Actions\ReceivePurchase;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index(): View
    {
        return view('purchases.index', ['purchases' => Purchase::with('supplier')->latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('purchases.create', [
            'products' => Product::where('is_service', false)->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request, ReceivePurchase $receive): RedirectResponse
    {
        if ($request->has('compose')) {
            return $this->composeRows($request);
        }
        $data = $request->validate([
            'supplier' => 'required|string|max:255',
            'reference' => 'required|string|max:100',
            'submission_id' => 'required|uuid',
            'currency' => 'required|string|size:3',
            'lines' => 'required|array|list|min:1|max:50',
            'lines.*.product_id' => 'required|integer|distinct|exists:products,id',
            'lines.*.quantity' => 'required|integer|between:1,9999',
            'lines.*.cost' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/D'],
            'lines.*.supplier_warranty_until' => 'nullable|date_format:Y-m-d',
            'lines.*.serial_numbers' => 'nullable|string|max:1000000',
        ]);
        $purchase = $receive->handle($request->user(), $data);

        return to_route('purchases.show', $purchase)->with('status', __('Purchase receipt posted.'));
    }

    public function show(Purchase $purchase): View
    {
        return view('purchases.show', [
            'purchase' => $purchase->load('lines.serials', 'supplier'),
            'payments' => DB::table('supplier_payments')->where('purchase_id', $purchase->id)->orderByDesc('id')->get(),
        ]);
    }

    public function bill(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate(['bill_number' => 'required|string|max:100']);
        DB::transaction(function () use ($request, $purchase, $data) {
            Supplier::lockForUpdate()->findOrFail($purchase->supplier_id);
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
            if ($purchase->bill_number === $data['bill_number']) {
                return;
            }
            if ($purchase->bill_number !== null || Purchase::where('supplier_id', $purchase->supplier_id)->where('bill_number', $data['bill_number'])->exists()) {
                throw ValidationException::withMessages(['bill_number' => __('This receipt or bill number already has a bill.')]);
            }
            $purchase->bill_number = $data['bill_number'];
            $purchase->billed_at = now();
            $purchase->billed_by = $request->user()->id;
            $purchase->save();
        }, attempts: 3);

        return back()->with('status', __('Supplier bill recorded at the receipt total.'));
    }

    public function pay(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'submission_id' => 'required|uuid',
            'method' => ['required', Rule::in(Payment::METHODS)],
            'amount' => ['required', 'regex:/^\d{1,14}(\.\d{1,2})?$/D', 'numeric', 'min:0.01'],
            'reference' => 'nullable|string|max:255',
        ]);
        DB::transaction(function () use ($request, $purchase, $data) {
            $purchase = Purchase::lockForUpdate()->findOrFail($purchase->id);
            if (DB::table('supplier_payments')->where('purchase_id', $purchase->id)->where('submission_id', $data['submission_id'])->exists()) {
                return;
            }
            $amount = Money::minor($data['amount']);
            if (! $purchase->billed_at || $amount > $purchase->total_minor - $purchase->paid_minor) {
                throw ValidationException::withMessages(['amount' => __('A payment requires a posted bill with sufficient balance due.')]);
            }
            DB::table('supplier_payments')->insert([
                'purchase_id' => $purchase->id,
                'submission_id' => $data['submission_id'],
                'user_id' => $request->user()->id,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'amount_minor' => $amount,
                'created_at' => now(),
            ]);
            $purchase->increment('paid_minor', $amount);

            activity('purchases')
                ->performedOn($purchase)
                ->event('supplier_payment')
                ->withProperties([
                    'amount_minor' => $amount,
                    'currency' => $purchase->currency,
                    'method' => $data['method'],
                    'reference' => $data['reference'] ?? null,
                ])
                ->log('Supplier payment recorded');
        }, attempts: 3);

        return back()->with('status', __('Supplier payment recorded.'));
    }
}
