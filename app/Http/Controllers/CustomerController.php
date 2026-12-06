<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Support\CustomerPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $customers = Customer::when($search !== '', function ($query) use ($search) {
            $query->where('name', 'like', "%$search%");
            if (preg_match('/^[+\d ().-]+$/D', $search) && filled($phone = CustomerPhone::digits($search))) {
                $query->orWhere('phone', 'like', "%$phone%");
            }
        })->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->contact($request);
        $customer = DB::transaction(fn () => Customer::registerContact($data['name'], $data['phone']), attempts: 3);

        return to_route('customers.show', $customer)->with('status', __('Customer saved.'));
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'invoices' => Gate::allows('viewAny', Invoice::class)
                ? $customer->invoices()->withSum('payments', 'amount_minor')->latest('id')->paginate(15, pageName: 'invoices_page')->withQueryString() : null,
            'quotes' => Gate::allows('viewAny', Quotation::class)
                ? $customer->quotations()->latest('id')->paginate(15, pageName: 'quotes_page')->withQueryString() : null,
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        try {
            $customer->update($this->contact($request));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['phone' => __('Another saved customer already has this name and phone number.')]);
        }

        return to_route('customers.show', $customer)->with('status', __('Customer updated.'));
    }

    public function fromInvoice(Invoice $invoice): RedirectResponse
    {
        return $this->saveContact($invoice);
    }

    public function fromQuotation(Quotation $quote): RedirectResponse
    {
        return $this->saveContact($quote);
    }

    private function saveContact(Invoice|Quotation $document): RedirectResponse
    {
        $customerId = DB::transaction(function () use ($document) {
            $quote = $document instanceof Quotation
                ? Quotation::lockForUpdate()->findOrFail($document->id)
                : Quotation::where('invoice_id', $document->id)->lockForUpdate()->first();
            $invoiceId = $document instanceof Invoice ? $document->id : $quote->invoice_id;
            $invoice = $invoiceId ? Invoice::lockForUpdate()->findOrFail($invoiceId) : null;

            $customerId = $quote->customer_id ?? $invoice->customer_id
                ?? Customer::registerContact($document->customer, $document->customer_phone)->id;
            foreach (array_filter([$quote, $invoice]) as $record) {
                if ($record->customer_id === null) {
                    $record->customer_id = $customerId;
                    $record->save();
                }
            }

            return $customerId;
        }, attempts: 3);

        return to_route('customers.show', $customerId)->with('status', __('Customer saved.'));
    }

    private function contact(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'not_regex:/^Walk-in customer$/i'],
            'phone' => ['nullable', 'string', 'max:40', CustomerPhone::RULE],
        ]);

        return ['name' => $data['name'], 'phone' => CustomerPhone::digits($data['phone'] ?? null)];
    }
}
