@php($order = $invoice->order)
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>فاتورة {{ $invoice->number }}</title>
    <style>
        @page { size: A4; margin: 15mm; }
        * { box-sizing: border-box; }
        body { font-family: Tahoma, Arial, sans-serif; color: #111; margin: 0; padding: 24px; background: #f3f4f6; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; padding: 32px; border-radius: 8px; }
        header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 16px; }
        h1 { margin: 0; font-size: 28px; }
        .muted { color: #6b7280; font-size: 14px; }
        .parties { display: flex; gap: 32px; margin: 24px 0; }
        .parties div { flex: 1; }
        h3 { margin: 0 0 6px; font-size: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; text-align: right; }
        th { background: #f9fafb; font-size: 14px; }
        .num { text-align: left; direction: ltr; }
        .total td { font-weight: bold; font-size: 18px; border-bottom: none; }
        .print-button { display: block; margin: 0 auto 16px; padding: 10px 24px; font-size: 16px; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { padding: 0; max-width: none; }
            .print-button { display: none; }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">طباعة / حفظ PDF</button>

    <div class="sheet">
        <header>
            <div>
                <h1>فاتورة</h1>
                <div class="muted">{{ config('app.name') }}</div>
            </div>
            <div>
                <div><strong>رقم الفاتورة:</strong> <span dir="ltr">{{ $invoice->number }}</span></div>
                <div><strong>تاريخ الإصدار:</strong> <span dir="ltr">{{ $invoice->issued_at->format('Y-m-d') }}</span></div>
                <div><strong>رقم الطلب:</strong> <span dir="ltr">{{ $order->id }}</span></div>
            </div>
        </header>

        <section class="parties">
            <div>
                <h3>العميل</h3>
                <div>{{ $order->user?->getFullName() }}</div>
                <div class="muted" dir="ltr">{{ $order->user?->email }}</div>
            </div>
            <div>
                <h3>عنوان الشحن</h3>
                <div>{{ collect($order->shipping_address)->filter()->implode('، ') ?: '-' }}</div>
            </div>
            <div>
                <h3>عنوان الفوترة</h3>
                <div>{{ collect($order->billing_address)->filter()->implode('، ') ?: '-' }}</div>
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>المنتج</th>
                    <th class="num">الكمية</th>
                    <th class="num">سعر الوحدة</th>
                    <th class="num">المجموع</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="num">{{ number_format((float) $item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="total">
                    <td colspan="3">الإجمالي</td>
                    <td class="num">{{ number_format((float) $order->total_amount, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</body>
</html>
