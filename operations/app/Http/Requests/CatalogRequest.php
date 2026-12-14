<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['request_id' => 'required|uuid'];
        if ($this->isMethod('DELETE')) {
            return $rules;
        }
        $rules += ['name' => 'required|string|max:100', 'active' => 'sometimes|boolean'];

        return match ($this->route('kind')) {
            'products' => $rules + ['sku' => 'required|string|max:60', 'unit' => 'required|string|max:30'],
            'partners' => $rules + ['role' => ['required', Rule::in(['SUPPLIER', 'DESTINATION', 'BOTH'])], 'contact' => 'nullable|string|max:254'],
            'locations' => $rules + ['kind' => ['required', Rule::in(['NORMAL', 'QUARANTINE'])], 'code' => 'nullable|string|max:40'],
            default => ['kind' => 'required|in:products,partners,locations'],
        };
    }
}
