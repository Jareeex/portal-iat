<?php

namespace App\Modules\Allowance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class PeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('allowance.manage');
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }
}
