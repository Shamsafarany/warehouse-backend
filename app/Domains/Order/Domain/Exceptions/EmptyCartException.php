<?php

namespace App\Domains\Order\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class EmptyCartException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكن إتمام الطلب، السلة فارغة.')
    {
        parent::__construct($message);
    }
}
