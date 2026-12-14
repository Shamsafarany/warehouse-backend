<?php

namespace App\Domains\Order\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class OrderNotInvoiceableException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكن إصدار فاتورة لطلب قيد الانتظار أو ملغى.')
    {
        parent::__construct($message);
    }
}
