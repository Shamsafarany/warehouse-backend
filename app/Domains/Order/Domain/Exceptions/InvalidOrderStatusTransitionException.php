<?php

namespace App\Domains\Order\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class InvalidOrderStatusTransitionException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكن تغيير حالة الطلب إلى الحالة المطلوبة.')
    {
        parent::__construct($message);
    }
}
