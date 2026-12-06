<?php

namespace App\Http\Controllers;

use App\Actions\SerialStock;
use App\Models\BusinessSetting;
use App\Models\Product;
use App\Models\SaleReturn;
use App\Support\InventoryCost;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $matchingSerial = fn ($serials) => $serials->where('number', $query);
        $products = Product::when($query !== '', fn ($builder) => $builder
            ->withExists(['serials as matches_serial' => $matchingSerial])
            ->where('name', 'like', "%$query%")->orWhere('sku', 'like', "%$query%")
            ->orWhere(fn ($barcode) => $barcode->matchingBarcode($query))->orWhereHas('serials', $matchingSerial))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('inventory.index', compact('products', 'query'));
    }

    public function create(): View
    {
        return view('inventory.create', ['product' => new Product]);
    }

    public function edit(Product $product): View
    {
        return view('inventory.create', compact('product'));
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->attributes($request));

        return to_route('inventory.show', $product)->with('status', $product->is_service ? __('Service added and available to invoice.') : __('Product added. Record a stock receipt to make it available for sale.'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $business = BusinessSetting::sharedLock()->findOrFail(BusinessSetting::WORKSPACE_ID);
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $attributes = $this->attributes($request, $product);
            if (! $product->tracks_serials && $attributes['tracks_serials']) {
                if (SaleReturn::whereHas('line', fn ($query) => $query->where('product_id', $product->id))->where('condition', 'inspection')->whereNull('released_at')->exists()) {
                    throw ValidationException::withMessages(['tracks_serials' => __('Finish inspecting existing returns before registering serials for this product.')]);
                }
                $openingCost = $product->inventory_cost_minor ?? ($attributes['unit_cost_minor'] * $product->stock);
                SerialStock::receive($product, $request->input('opening_serials'), $product->stock, null, 'opening_serials',
                    costCurrency: $business->currency, totalCost: $product->stock === 0 ? null : $openingCost);
                $product->inventory_cost_tracked = false;
                $product->inventory_cost_minor = null;
            } elseif ($product->inventory_cost_tracked && $product->inventory_cost_minor === null) {
                $product->inventory_cost_minor = $product->stock * $attributes['unit_cost_minor'];
            }
            $product->update($attributes);
        }, attempts: 3);

        return to_route('inventory.show', $product)->with('status', __('Product updated.'));
    }

    public function show(Request $request, Product $product): View
    {
        $serialSearch = $request->validate(['serial' => 'nullable|string|max:100'])['serial'] ?? '';

        return view('inventory.show', [
            'product' => $product,
            'movements' => $product->movements()->with('invoice')->latest('id')->paginate(20)->withQueryString(),
            'serialSearch' => $serialSearch,
            'serials' => $product->tracks_serials ? $product->serials()->with(['receivedMovement', 'outgoingMovement.invoice', 'purchaseLine.purchase.supplier'])
                ->when($serialSearch !== '', fn ($query) => $query->where('number', $serialSearch))
                ->latest('id')->paginate(20, pageName: 'units_page')->withQueryString() : null,
        ]);
    }

    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(['in', 'out'])],
            'quantity' => 'required|integer|between:1,999999',
            'reason' => 'required|string|max:255',
            'submission_id' => 'required|uuid',
            'serial_numbers' => 'nullable|string|max:1000000',
        ]);
        DB::transaction(function () use ($product, $data, $request) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            if ($product->is_service) {
                throw ValidationException::withMessages(['quantity' => __('Services have no physical stock.')]);
            }
            if ($product->movements()->where('submission_id', $data['submission_id'])->exists()) {
                return;
            }
            $change = $data['direction'] === 'in' ? (int) $data['quantity'] : -$data['quantity'];
            if ($product->stock + $change < 0) {
                throw ValidationException::withMessages(['quantity' => __('This adjustment exceeds the available stock.')]);
            }
            $movement = $product->movements()->create([
                'submission_id' => $data['submission_id'],
                'user_id' => $request->user()->id,
                'quantity' => $change,
                'reason' => $data['reason'],
            ]);
            if ($product->tracks_serials) {
                $product->stock += $change;
                if ($change > 0) {
                    SerialStock::receive($product, $data['serial_numbers'] ?? null, $change, $movement, 'serial_numbers');
                } else {
                    SerialStock::issue($product, $data['serial_numbers'] ?? null, $movement, null, 'serial_numbers');
                }
            } elseif ($change > 0) {
                $cost = $product->unit_cost_minor === null ? null : $product->unit_cost_minor * $change;
                InventoryCost::add($product, $change, $cost);
            } else {
                InventoryCost::remove($product, -$change);
            }
            $product->save();

            activity('inventory')
                ->performedOn($product)
                ->event('stock_adjusted')
                ->withProperties([
                    'quantity' => $change,
                    'reason' => $data['reason'],
                ])
                ->log('Stock adjusted');
        }, attempts: 3);

        return to_route('inventory.show', $product)->with('status', __('Stock adjustment recorded.'));
    }

    private function attributes(Request $request, ?Product $product = null): array
    {
        $unique = Rule::unique('products', 'sku');
        $uniqueBarcode = Rule::unique('products', 'supplier_barcode');
        if ($product) {
            $unique->ignore($product);
            $uniqueBarcode->ignore($product);
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['required', 'string', 'max:64', $unique],
            'supplier_barcode' => ['nullable', 'string', 'regex:/^[\x20-\x7E]{1,64}$/D', 'not_regex:/^BNK-/i', $uniqueBarcode],
            'price' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/', 'numeric', 'min:0.01'],
            'unit_cost' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/', 'numeric', 'min:0'],
            'reorder_level' => 'required|integer|between:0,999999',
            'tracks_serials' => 'sometimes|boolean',
            'opening_serials' => 'nullable|string|max:1000000',
            'is_service' => 'sometimes|boolean', 'warranty_months' => 'sometimes|integer|between:0,120',
        ], [
            'supplier_barcode.not_regex' => __('BNK- is reserved for Bonik price tags.'),
            'supplier_barcode.regex' => __('Use up to 64 printable ASCII characters.'),
        ]);

        return [
            'is_service' => $product->is_service ?? $request->boolean('is_service'),
            'warranty_months' => $data['warranty_months'] ?? $product->warranty_months ?? 0,
            'name' => $data['name'], 'sku' => $data['sku'],
            'price_minor' => Money::minor($data['price']), 'reorder_level' => $data['reorder_level'],
            'unit_cost_minor' => Money::minor($data['unit_cost']),
            'tracks_serials' => ! ($product->is_service ?? $request->boolean('is_service')) && ($product?->tracks_serials || $request->boolean('tracks_serials')),
            'supplier_barcode' => array_key_exists('supplier_barcode', $data) ? $data['supplier_barcode'] : $product?->supplier_barcode,
        ];
    }
}
