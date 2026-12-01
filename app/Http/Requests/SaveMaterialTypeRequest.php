<?php

namespace App\Http\Requests;

use App\Models\MaterialType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

class SaveMaterialTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->has('name') || ! $this->filled('name')) {
                return;
            }

            $normalizedName = mb_strtolower(trim((string) $this->input('name')), 'UTF-8');
            $materialType = $this->route('materialType');
            $exists = DB::table('material_types')
                ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                ->when($materialType instanceof MaterialType, function ($query) use ($materialType) {
                    $query->where('id', '!=', $materialType->id);
                })
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', __('tablar.material_type.duplicate_name'));
            }
        });
    }
}
