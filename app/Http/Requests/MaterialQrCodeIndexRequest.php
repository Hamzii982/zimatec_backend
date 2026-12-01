<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MaterialQrCodeIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'integer', 'exists:material_types,id'],
            'lager' => ['nullable', 'integer', 'exists:lager,id'],
            'shelf' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'selected' => ['sometimes', 'array', 'max:200'],
            'selected.*' => ['required', 'integer', 'distinct', 'exists:materials,id'],
        ];
    }
}
