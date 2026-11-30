<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PrintMaterialQrCodesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'selected' => ['required', 'array', 'min:1', 'max:200'],
            'selected.*' => ['required', 'integer', 'distinct', 'exists:materials,id'],
        ];
    }
}
