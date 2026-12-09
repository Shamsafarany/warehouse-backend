<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تم استلام طلبك بنجاح</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; direction: rtl; text-align: right;">
    <h2>مرحباً {{ $order->user->getFullName() }}،</h2>
    <p>شكراً لطلبك! تم استلام طلبك رقم <strong>{{ $order->id }}</strong> وهو الآن قيد المراجعة.</p>

    <table cellpadding="6" style="border-collapse: collapse; width: 100%;">
        <tr style="background: #f2f2f2;">
            <th>المنتج</th>
            <th>الكمية</th>
            <th>سعر الوحدة</th>
            <th>المجموع</th>
        </tr>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $item->unit_price }}</td>
                <td>{{ $item->subtotal }}</td>
            </tr>
        @endforeach
    </table>

    <p><strong>الإجمالي: {{ $order->total_amount }}</strong></p>
    <p>سنرسل لك تحديثاً عند تغيير حالة طلبك.</p>
</body>
</html>
