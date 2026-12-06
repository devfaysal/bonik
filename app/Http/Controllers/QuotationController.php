<?php

namespace App\Http\Controllers;

use App\Actions\IssueInvoice;
use App\Http\Requests\ConvertQuotationRequest;
use App\Http\Requests\StoreQuotationRequest;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Kit;
use App\Models\Product;
use App\Models\Quotation;
use App\Support\CustomerPhone;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuotationController extends Controller
{
    public function index(): View
    {
        return view('quotes.index', ['quotes' => Quotation::latest('id')->paginate(20), 'kits' => Kit::orderBy('name')->get()]);
    }

    public function create(Request $request): View
    {
        if ($request->filled('customer_id')) {
            Gate::authorize('viewAny', Customer::class);
        }
        $data = $request->validate(['kit' => 'nullable|integer|exists:kits,id', 'customer_id' => 'nullable|integer|exists:customers,id']);
        $kit = isset($data['kit']) ? Kit::findOrFail($data['kit']) : null;

        return view('quotes.create', ['kit' => $kit, 'products' => Product::orderBy('name')->get(),
            'selectedCustomerId' => $data['customer_id'] ?? null,
            'customers' => Gate::allows('viewAny', Customer::class)
                ? Customer::orderBy('name')->orderBy('id')->get(['id', 'name', 'phone']) : null,
        ]);
    }

    public function store(StoreQuotationRequest $request): RedirectResponse
    {
        if ($request->has('compose')) {
            return $this->composeRows($request);
        }
        $data = $request->validated();
        if ($request->savesKit()) {
            $lines = collect($data['lines'])->map(fn ($line) => ['product_id' => (int) $line['product_id'], 'quantity' => (int) $line['quantity']])->all();
            $kit = Kit::firstOrCreate(['name' => $data['kit_name']], ['lines' => $lines]);
            if ($kit->lines != $lines) {
                throw ValidationException::withMessages(['kit_name' => __('A kit with this name already has different components.')]);
            }

            return to_route('quotes.index')->with('status', __('Kit saved.'));
        }

        $quote = DB::transaction(function () use ($data, $request) {
            $business = BusinessSetting::sharedLock()->findOrFail(BusinessSetting::WORKSPACE_ID);
            if ($existing = Quotation::where('submission_id', $data['submission_id'])->first()) {
                return $existing;
            }
            if ($data['currency'] !== $business->currency || $data['valid_until'] < now($business->timezone)->toDateString()) {
                throw ValidationException::withMessages(['valid_until' => __('Check the currency and enter a current or future expiry date.')]);
            }
            $products = Product::whereKey(array_column($data['lines'], 'product_id'))->orderBy('id')->sharedLock()->get()->keyBy('id');
            $total = 0;
            $lines = [];
            foreach ($data['lines'] as $row) {
                $product = $products->get($row['product_id']);
                $price = isset($row['price']) ? Money::minor($row['price']) : $product->price_minor;
                $quantity = (int) $row['quantity'];
                $lines[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'price' => $price,
                ];
                $total += $price * $quantity;
            }

            $account = isset($data['customer_id']) ? Customer::sharedLock()->findOrFail($data['customer_id']) : null;
            $quote = new Quotation([
                'submission_id' => $data['submission_id'],
                'customer_id' => $account?->id,
                'customer' => $account->name ?? $data['customer'],
                'customer_phone' => $account ? $account->phone : CustomerPhone::digits($data['customer_phone'] ?? null),
                'site' => $data['site'] ?? null,
                'valid_until' => $data['valid_until'],
                'user_id' => $request->user()->id,
                'currency' => $business->currency,
                'total_minor' => $total,
                'lines' => $lines,
                'seller_details' => $business->only(['name', 'address', 'phone', 'email']),
            ]);
            // A repeated submission keeps the first price and customer snapshots.
            Quotation::upsert([$quote->getAttributes()], ['submission_id'], ['submission_id']);

            $stored = Quotation::where('submission_id', $data['submission_id'])->lockForUpdate()->firstOrFail();
            activity('quotes')
                ->performedOn($stored)
                ->event('created')
                ->withChanges([
                    'attributes' => [
                        'customer' => $stored->customer,
                        'currency' => $stored->currency,
                        'total_minor' => $stored->total_minor,
                        'valid_until' => $stored->valid_until,
                    ],
                ])
                ->log('created');
            if ($stored->customer_id === null && $request->boolean('save_customer')) {
                $stored->customer_id = Customer::registerContact($stored->customer, $stored->customer_phone)->id;
                $stored->save();
            }

            return $stored;
        }, attempts: 3);

        return to_route('quotes.show', $quote);
    }

    public function show(Quotation $quote): View
    {
        return view('quotes.show', [
            'quote' => $quote,
            'products' => Product::whereKey(array_column($quote->lines, 'product_id'))->get()->keyBy('id'),
        ]);
    }

    public function accept(Quotation $quote): RedirectResponse
    {
        DB::transaction(function () use ($quote) {
            $quote = Quotation::lockForUpdate()->findOrFail($quote->id);
            if ($quote->accepted_at) {
                return;
            }
            if ($quote->valid_until < now(app(BusinessSetting::class)->timezone)->toDateString()) {
                throw ValidationException::withMessages(['quote' => __('This quotation has expired. Issue a new quotation.')]);
            }
            $quote->accepted_at = now();
            $quote->accepted_by = auth()->id();
            $quote->save();
        });

        return back()->with('status', __('Quotation accepted.'));
    }

    public function convert(ConvertQuotationRequest $request, Quotation $quote, IssueInvoice $issue): RedirectResponse
    {
        $data = $request->validated();
        $invoice = DB::transaction(function () use ($request, $data, $quote, $issue) {
            $quote = Quotation::lockForUpdate()->findOrFail($quote->id);
            if ($quote->invoice_id) {
                return $quote->invoice_id;
            }
            if (! $quote->accepted_at || count($data['lines']) !== count($quote->lines)) {
                throw ValidationException::withMessages(['quote' => __('Accept the quotation and review all lines before issuing.')]);
            }
            $lines = [];
            foreach ($quote->lines as $key => $line) {
                $quantity = (int) $data['lines'][$key]['quantity'];
                if ($quantity > $line['quantity']) {
                    throw ValidationException::withMessages(["lines.$key.quantity" => __('Supplied quantity exceeds the quotation.')]);
                }
                if ($quantity > 0) {
                    $lines[$key] = [
                        'quantity' => $quantity,
                        'product_id' => $line['product_id'],
                        'serial_numbers' => $data['lines'][$key]['serial_numbers'] ?? null,
                    ];
                }
            }
            if (! $lines) {
                throw ValidationException::withMessages(['quote' => __('Enter at least one supplied item.')]);
            }
            $invoice = $issue->handle($request->user(), $quote->customer, $lines, (string) Str::uuid(), $quote->currency, $quote->customer_phone, array_column($quote->lines, 'price', 'product_id'), customerId: $quote->customer_id);
            $quote->invoice_id = $invoice->id;
            $quote->save();

            return $invoice->id;
        }, attempts: 3);

        return to_route('invoices.show', $invoice);
    }
}
