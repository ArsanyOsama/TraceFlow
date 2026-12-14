<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['request_id' => 'required|uuid', 'batch_id' => 'required|uuid', 'expected_version' => 'required|integer|min:1', 'from_location' => 'required|uuid|exists:pgsql.ops.locations,id', 'to_location' => 'required|uuid|different:from_location|exists:pgsql.ops.locations,id', 'qty' => 'required|integer|min:1|max:100000000'];
    }
}
