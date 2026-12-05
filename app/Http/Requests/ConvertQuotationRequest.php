<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConvertQuotationRequest extends FormRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'lines' => 'required|array|list|min:1|max:50',
            'lines.*.quantity' => 'required|integer|between:0,9999',
            'lines.*.serial_numbers' => 'nullable|string|max:1000000',
        ];
    }
}
