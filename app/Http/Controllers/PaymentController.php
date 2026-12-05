<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SaleReturn;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(): View
    {
        return view('payments.index', [
            'payments' => Payment::with('invoice')->latest('id')->paginate(20)->withQueryString(),
            'refunds' => SaleReturn::with('invoice')->where('refund_minor', '>', 0)->latest('id')->paginate(20, pageName: 'refund_page')->withQueryString(),
        ]);
    }

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,14}(\.\d{1,2})?$/', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'reference' => 'nullable|string|max:255',
            'submission_id' => 'required|uuid',
        ]);

        DB::transaction(function () use ($invoice, $request, $data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->payments()->where('submission_id', $data['submission_id'])->exists()) {
                return;
            }

            $amount = Money::minor($data['amount']);
            if ($amount > $invoice->balanceMinor()) {
                throw ValidationException::withMessages(['amount' => __('The payment exceeds the remaining balance.')]);
            }

            $invoice->payments()->create([
                'user_id' => $request->user()->id,
                'submission_id' => $data['submission_id'],
                'amount_minor' => $amount, 'method' => $data['method'], 'reference' => $data['reference'] ?? null,
            ]);
        }, attempts: 3);

        return to_route('invoices.show', $invoice)->with('status', __('Payment recorded.'));
    }
}
