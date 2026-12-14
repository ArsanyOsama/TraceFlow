<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['request_id' => 'required|uuid'];
        if ($this->route('action')) {
            return $rules + ['expected_version' => 'required|integer|min:1'];
        }

        return $rules + ['product_id' => 'required|uuid|exists:pgsql.ops.products,id', 'destination_id' => 'required|uuid|exists:pgsql.ops.partners,id', 'qty' => 'required|integer|min:1|max:100000000', 'planned_dispatch_date' => 'required|date_format:Y-m-d'];
    }
}
