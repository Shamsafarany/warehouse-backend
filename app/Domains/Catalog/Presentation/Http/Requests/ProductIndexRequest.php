<?php

namespace App\Domains\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'string', 'exists:categories,id'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => array_merge(
                ['nullable', 'numeric', 'min:0'],
                $this->filled('min_price') ? ['gte:min_price'] : []
            ),
            'in_stock' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['price', 'name', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.max' => 'يجب ألا يتجاوز نص البحث 100 حرف.',
            'category_id.exists' => 'التصنيف المحدد غير موجود في النظام.',
            'min_price.numeric' => 'يجب أن يكون الحد الأدنى للسعر قيمة رقمية.',
            'min_price.min' => 'يجب ألا يقل الحد الأدنى للسعر عن الصفر.',
            'max_price.numeric' => 'يجب أن يكون الحد الأقصى للسعر قيمة رقمية.',
            'max_price.min' => 'يجب ألا يقل الحد الأقصى للسعر عن الصفر.',
            'max_price.gte' => 'يجب ألا يقل الحد الأقصى للسعر عن الحد الأدنى.',
            'in_stock.boolean' => 'حقل التوفر في المخزون يجب أن يكون 1 أو 0.',
            'is_active.boolean' => 'حقل حالة التفعيل يجب أن يكون 1 أو 0.',
            'sort.in' => 'الترتيب يجب أن يكون price أو name أو created_at.',
            'direction.in' => 'اتجاه الترتيب يجب أن يكون asc أو desc.',
            'per_page.integer' => 'عدد العناصر في الصفحة يجب أن يكون رقماً صحيحاً.',
            'per_page.min' => 'عدد العناصر في الصفحة يجب ألا يقل عن 1.',
            'per_page.max' => 'عدد العناصر في الصفحة يجب ألا يتجاوز 100.',
        ];
    }
}
