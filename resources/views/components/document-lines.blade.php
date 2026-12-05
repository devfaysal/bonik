@props(['products','purchase'=>false,'initial'=>[['quantity'=>1]]])
@php($rows = array_slice((array)old('lines',$initial),0,50))
@foreach ($rows as $i=>$row)
    <fieldset class="space-y-3 border-t border-zinc-200 pt-4">
        <legend class="pr-2 font-semibold">{{ __('Item :number', ['number' => $loop->iteration]) }}</legend>
        <flux:select :label="__('Product')" name="lines[{{ $i }}][product_id]" error:name="lines.{{ $i }}.product_id" required>
            <flux:select.option value="">{{ __('Select a product') }}</flux:select.option>
            @foreach($products as $product)
                <flux:select.option :value="$product->id" :selected="($row['product_id'] ?? '') == $product->id">{{ $product->name }} · {{ $product->sku }}</flux:select.option>
            @endforeach
        </flux:select>
        <div class="form-pair">
            <flux:input :label="__('Quantity')" type="number" min="1" max="9999" name="lines[{{ $i }}][quantity]" error:name="lines.{{ $i }}.quantity" :value="$row['quantity'] ?? 1" required />
            @if ($purchase)
                <flux:input :label="__('Receipt unit cost')" type="number" min="0" step=".01" name="lines[{{ $i }}][cost]" error:name="lines.{{ $i }}.cost" :value="$row['cost'] ?? ''" required />
            @else
                <flux:input :label="__('Quoted unit price')" :placeholder="__('Current selling price')" type="number" min="0" step=".01" name="lines[{{ $i }}][price]" error:name="lines.{{ $i }}.price" :value="$row['price'] ?? ''" />
            @endif
        </div>
        @if ($purchase)
            <flux:textarea :label="__('Manufacturer serials')" :description="__('One per unit for serialized products.')" name="lines[{{ $i }}][serial_numbers]" error:name="lines.{{ $i }}.serial_numbers" rows="2">{{ $row['serial_numbers'] ?? '' }}</flux:textarea>
            <flux:input :label="__('Supplier warranty through (optional)')" type="date" name="lines[{{ $i }}][supplier_warranty_until]" error:name="lines.{{ $i }}.supplier_warranty_until" :value="$row['supplier_warranty_until'] ?? ''" />
        @endif
        @if (count($rows)>1)<flux:button type="submit" name="compose" :value="(string)$i" formnovalidate size="sm">{{ __('Remove item :number', ['number' => $loop->iteration]) }}</flux:button>@endif
    </fieldset>
@endforeach
@if (count($rows)<50)<flux:button type="submit" name="compose" value="add" formnovalidate icon="plus" size="sm">{{ __('Add item') }}</flux:button>@endif
