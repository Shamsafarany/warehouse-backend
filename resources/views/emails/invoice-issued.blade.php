<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>فاتورة طلبك</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; direction: rtl; text-align: right;">
    <h2>مرحباً {{ $invoice->order->user->getFullName() }}،</h2>
    <p>تم تأكيد طلبك رقم <strong>{{ $invoice->order->id }}</strong>، وهذه فاتورتك رقم <strong dir="ltr">{{ $invoice->number }}</strong>.</p>
    <p><strong>الإجمالي: {{ number_format((float) $invoice->order->total_amount, 2) }}</strong></p>
    <p>الفاتورة مرفقة بهذه الرسالة. افتح الملف المرفق ثم اختر طباعة ثم حفظ كملف PDF.</p>
</body>
</html>
