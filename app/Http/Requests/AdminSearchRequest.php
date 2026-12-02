<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AdminSearchRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('q') && $this->filled('keyword')) {
            $this->merge(['q' => $this->input('keyword')]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:160'],
            'keyword' => ['nullable', 'string', 'max:160'],
            'type' => ['nullable', 'in:all,projects,users,materials'],
            'scope' => ['nullable', 'in:all,projects,users,materials'],
            'sort' => ['nullable', 'in:relevance,newest'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'project_status_id' => ['nullable', 'integer', 'exists:project_statuses,id'],
            'material_status' => ['nullable', 'in:notified,ordered,blocked,delivered'],
            'user_type' => ['nullable', 'in:admin,user'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'company' => ['nullable', 'string', 'max:20'],
            'department' => ['nullable', 'string', 'max:120'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'has_positions' => ['nullable', 'in:yes,no'],
            'has_bauteile' => ['nullable', 'in:yes,no'],
            'lager_id' => ['nullable', 'integer', 'exists:lager,id'],
            'material_type_id' => ['nullable', 'integer', 'exists:material_types,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'quantity_min' => ['nullable', 'integer', 'min:0'],
            'quantity_max' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'in:0,1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $min = $this->input('quantity_min');
            $max = $this->input('quantity_max');

            if ($min !== null && $max !== null && (int) $min > (int) $max) {
                $validator->errors()->add('quantity_max', __('search.validation.quantity_range'));
            }

            $dateFrom = $this->input('date_from');
            $dateTo = $this->input('date_to');

            if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
                $validator->errors()->add('date_to', __('validation.after_or_equal', [
                    'attribute' => __('search.filters.date_to'),
                    'date' => __('search.filters.date_from'),
                ]));
            }
        });
    }
}
