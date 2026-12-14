<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['request_id' => 'required|uuid', 'product_id' => 'required|uuid|exists:pgsql.ops.products,id', 'supplier_id' => 'required|uuid|exists:pgsql.ops.partners,id', 'supplier_lot' => 'required|string|max:100', 'expiry_date' => 'required|date_format:Y-m-d', 'location_id' => 'required|uuid|exists:pgsql.ops.locations,id', 'qty' => 'required|integer|min:1|max:100000000'];
    }
}
