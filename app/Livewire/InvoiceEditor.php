<?php

namespace App\Livewire;

use App\Actions\IssueInvoice;
use App\Models\BusinessSetting;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Support\CustomerPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class InvoiceEditor extends Component
{
    public string $customer = '';

    public ?string $customerPhone = null;

    public ?string $customerId = null;

    public bool $saveCustomer = false;

    public array $lines = [];

    #[Locked]
    public string $submissionId;

    #[Locked]
    public string $currency;

    public function mount(): void
    {
        Gate::authorize('create', Invoice::class);
        $this->submissionId = (string) Str::uuid();
        $this->currency = app(BusinessSetting::class)->currency;
        $selected = request()->query('customer_id');
        if (filled($selected)) {
            Gate::authorize('viewAny', Customer::class);
            if (is_scalar($selected) && ctype_digit((string) $selected) && Customer::whereKey($selected)->exists()) {
                $this->customerId = (string) $selected;
            }
        }
        $this->addLine();
    }

    public function addLine(): void
    {
        if (count($this->lines) < 50) {
            $this->lines[(string) Str::uuid()] = ['product_id' => '', 'quantity' => 1];
        }
    }

    public function removeLine(string $key): void
    {
        if (count($this->lines) > 1) {
            unset($this->lines[$key]);
        }
    }

    public function scan(string $barcode): void
    {
        $this->resetValidation('scanCode');
        $barcode = trim($barcode);
        $product = $barcode !== '' && strlen($barcode) <= 64
            ? Product::matchingBarcode($barcode)->first() : null;
        if (! $product) {
            $this->addError('scanCode', __('No product matches this barcode.'));

            return;
        }

        $items = collect($this->lines);
        $key = $items->search(fn ($line) => (string) ($line['product_id'] ?? '') === (string) $product->id);
        $quantity = 1;
        if ($key !== false) {
            $current = filter_var($this->lines[$key]['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($current === false || $current < 1) {
                $this->addError('scanCode', __('Correct the quantity on this invoice line before scanning it again.'));

                return;
            }
            $quantity = $current + 1;
        }

        if ($quantity > 9999 || (! $product->is_service && $quantity > $product->stock)) {
            $this->addError('scanCode', __('Cannot add another unit of :product. Available stock: :stock. Maximum per line: 9,999.', ['product' => $product->name, 'stock' => $product->stock]));

            return;
        }

        if ($key === false) {
            $key = $items->search(fn ($line) => blank($line['product_id'] ?? null));
            if ($key === false && count($this->lines) >= 50) {
                $this->addError('scanCode', __('An invoice can contain up to 50 items.'));

                return;
            }
        }

        $key = $key === false ? (string) Str::uuid() : $key;
        $this->lines[$key]['product_id'] = $product->id;
        $this->lines[$key]['quantity'] = $quantity;
    }

    public function updatedLines(mixed $value, ?string $key = null): void
    {
        if ($key !== null && str_ends_with($key, '.product_id')) {
            unset($this->lines[Str::beforeLast($key, '.')]['serial_numbers']);
        }
    }

    public function save(IssueInvoice $issue): void
    {
        Gate::authorize('create', Invoice::class);
        if (filled($this->customerId)) {
            Gate::authorize('viewAny', Customer::class);
        }
        if ($this->saveCustomer) {
            Gate::authorize('create', Customer::class);
        }
        $this->customer = trim($this->customer);
        $data = $this->validate([
            'customerId' => ['nullable', 'integer', 'exists:customers,id'],
            'customer' => [Rule::excludeIf(filled($this->customerId)), $this->saveCustomer ? 'required' : 'nullable', 'string', 'max:255'],
            'customerPhone' => [Rule::excludeIf(filled($this->customerId)), 'nullable', 'string', 'max:40', CustomerPhone::RULE],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*' => ['required', 'array:product_id,quantity,serial_numbers'],
            'lines.*.serial_numbers' => ['nullable', 'string', 'max:1000000'],
            'lines.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'integer', 'between:1,9999'],
        ], attributes: [
            'lines.*.product_id' => __('product'),
            'lines.*.quantity' => __('quantity'),
        ]);
        $account = filled($this->customerId) ? Customer::findOrFail($this->customerId) : null;
        $invoice = $issue->handle(
            auth()->user(), $account->name ?? (filled($this->customer) ? $this->customer : Customer::WALK_IN),
            $data['lines'], $this->submissionId, $this->currency,
            $account ? $account->phone : $this->customerPhone,
            customerId: $account?->id, saveCustomer: $this->saveCustomer && ! $account,
        );
        session()->flash('status', __('Invoice issued and stock updated.'));
        $this->redirectRoute('invoices.show', $invoice);
    }

    public function render(): View
    {
        $products = Product::orderBy('name')->get()->keyBy('id');
        $amounts = [];
        foreach ($this->lines as $key => $line) {
            $id = filter_var($line['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT);
            $amounts[$key] = ($products->get($id)->price_minor ?? 0) * min(9999, max(0, (int) $quantity));
        }

        return view('livewire.invoice-editor', [
            'products' => $products, 'amounts' => $amounts,
            'customers' => Gate::allows('viewAny', Customer::class)
                ? Customer::orderBy('name')->orderBy('id')->get(['id', 'name', 'phone']) : null,
        ]);
    }
}
