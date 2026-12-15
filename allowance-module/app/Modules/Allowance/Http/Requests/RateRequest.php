<?php

namespace App\Modules\Allowance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('allowance.manage');
    }

    public function rules(): array
    {
        $employeeId = $this->input('employee_id') ?: null;

        return [
            'employee_id' => ['nullable', 'exists:employees,id'],
            'meal_rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'transport_rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'effective_from' => ['required', 'date',
                Rule::unique('allowance_rates', 'effective_from')
                    ->where(fn ($q) => $employeeId ? $q->where('employee_id', $employeeId) : $q->whereNull('employee_id'))
                    ->ignore($this->route('rate')?->id)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['effective_from.unique' => 'Sudah ada tarif dengan tanggal berlaku yang sama untuk target ini.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['employee_id' => $this->input('employee_id') ?: null]);
    }
}
