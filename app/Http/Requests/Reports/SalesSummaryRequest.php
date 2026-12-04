<?php

namespace App\Http\Requests\Reports;

use Illuminate\Foundation\Http\FormRequest;

class SalesSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'manager'], true);
    }

    public function rules(): array
    {
        return [
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'integer',
            'region_ids' => 'required|array|min:1',
            'region_ids.*' => 'integer',
        ];
    }
}
