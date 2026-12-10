<?php

namespace App\Domains\Order\Presentation\Http\Requests;

use App\Domains\Order\Domain\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => array_merge(
                ['nullable', 'date'],
                $this->filled('from') ? ['after_or_equal:from'] : []
            ),
            'sort' => ['nullable', Rule::in(['created_at', 'total_amount'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.enum' => 'حالة الطلب المدخلة غير صالحة أو غير معروفة.',
            'from.date' => 'تاريخ البداية غير صالح.',
            'to.date' => 'تاريخ النهاية غير صالح.',
            'to.after_or_equal' => 'يجب ألا يسبق تاريخ النهاية تاريخ البداية.',
            'sort.in' => 'الترتيب يجب أن يكون created_at أو total_amount.',
            'direction.in' => 'اتجاه الترتيب يجب أن يكون asc أو desc.',
            'per_page.integer' => 'عدد العناصر في الصفحة يجب أن يكون رقماً صحيحاً.',
            'per_page.min' => 'عدد العناصر في الصفحة يجب ألا يقل عن 1.',
            'per_page.max' => 'عدد العناصر في الصفحة يجب ألا يتجاوز 100.',
        ];
    }
}
