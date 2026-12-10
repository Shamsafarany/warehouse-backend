<?php

namespace App\Domains\Inventory\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'low_stock' => ['nullable', 'boolean'],
            'out_of_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['stock_quantity', 'created_at', 'updated_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.max' => 'يجب ألا يتجاوز نص البحث 100 حرف.',
            'low_stock.boolean' => 'حقل المخزون المنخفض يجب أن يكون 1 أو 0.',
            'out_of_stock.boolean' => 'حقل نفاد المخزون يجب أن يكون 1 أو 0.',
            'sort.in' => 'الترتيب يجب أن يكون stock_quantity أو created_at أو updated_at.',
            'direction.in' => 'اتجاه الترتيب يجب أن يكون asc أو desc.',
            'per_page.integer' => 'عدد العناصر في الصفحة يجب أن يكون رقماً صحيحاً.',
            'per_page.min' => 'عدد العناصر في الصفحة يجب ألا يقل عن 1.',
            'per_page.max' => 'عدد العناصر في الصفحة يجب ألا يتجاوز 100.',
        ];
    }
}
