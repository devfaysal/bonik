<?php

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\CustomerPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (! $this->filled('customer_id') || Gate::allows('viewAny', Customer::class))
            && (! $this->boolean('save_customer') || Gate::allows('create', Customer::class));
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        // Draft row edits use the same validation as the purchase form.
        if ($this->has('compose')) {
            return [];
        }

        $lines = [
            'lines' => 'required|array|list|min:1|max:50',
            'lines.*.product_id' => 'required|integer|distinct|exists:products,id',
            'lines.*.quantity' => 'required|integer|between:1,9999',
        ];

        if ($this->savesKit()) {
            return $lines + ['kit_name' => 'required|string|max:255'];
        }

        return $lines + [
            'customer_id' => 'nullable|integer|exists:customers,id',
            'save_customer' => 'sometimes|boolean',
            'customer' => [Rule::excludeIf($this->filled('customer_id')), 'required', 'string', 'max:255'],
            'customer_phone' => [Rule::excludeIf($this->filled('customer_id')), 'nullable', 'string', 'max:40', CustomerPhone::RULE],
            'site' => 'nullable|string|max:255',
            'valid_until' => 'required|date_format:Y-m-d',
            'submission_id' => 'required|uuid',
            'currency' => 'required|string|size:3',
            'lines.*.price' => ['nullable', 'regex:/^\d{1,7}(\.\d{1,2})?$/D'],
        ];
    }

    public function savesKit(): bool
    {
        return $this->input('action') === 'kit';
    }
}
