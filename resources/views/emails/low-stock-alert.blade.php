<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>تنبيه: مخزون منخفض</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; direction: rtl; text-align: right;">
    <h2>تنبيه مخزون منخفض</h2>
    <p>المنتج <strong>{{ $inventory->product->name }}</strong> أصبح مخزونه منخفضاً.</p>
    <p>الكمية المتبقية: <strong>{{ $inventory->stock_quantity }}</strong></p>
    <p>الحد الأدنى للتنبيه: {{ $inventory->low_stock_threshold }}</p>
    <p>يرجى إعادة تعبئة المخزون في أقرب وقت.</p>
</body>
</html>
